import re
import socket
import ssl
from urllib.parse import urlparse
import datetime
try:
    from whois import whois as whois_lookup
except Exception:
    whois_lookup = None
try:
    import requests
except Exception:
    requests = None
try:
    from bs4 import BeautifulSoup
except Exception:
    BeautifulSoup = None

SUSPICIOUS_TLDS = {'.tk', '.ml', '.cf', '.gq', '.ru'}
SUSPICIOUS_EXTS = {'.exe', '.apk', '.bat', '.cmd'}

def is_ip(host):
    try:
        socket.inet_aton(host)
        return True
    except Exception:
        return False

def extract_features(url: str) -> dict:
    u = url if url.startswith('http') else 'http://' + url
    parsed = urlparse(u)
    host = parsed.hostname or ''
    path = parsed.path or ''
    features = {}
    features['length'] = len(u)
    features['has_https'] = parsed.scheme == 'https'
    features['ip_in_url'] = is_ip(host)
    features['at_symbol'] = '@' in u
    features['count_hyphens'] = u.count('-')
    features['count_digits'] = sum(c.isdigit() for c in u)
    features['subdomain_count'] = host.count('.') - 1 if host else 0
    features['suspicious_tld'] = any(host.endswith(t.lstrip('.')) or host.endswith(t) for t in SUSPICIOUS_TLDS)
    features['suspicious_ext'] = any(path.lower().endswith(ext) for ext in SUSPICIOUS_EXTS)

    # SSL certificate basic probe
    try:
        ctx = ssl.create_default_context()
        with socket.create_connection((host, 443), timeout=3) as sock:
            with ctx.wrap_socket(sock, server_hostname=host) as ssock:
                cert = ssock.getpeercert()
                notAfter = cert.get('notAfter')
                if notAfter:
                    exp = datetime.datetime.strptime(notAfter, '%b %d %H:%M:%S %Y %Z') if isinstance(notAfter, str) else None
                    features['ssl_expires'] = exp.isoformat() if exp else None
                features['ssl_issuer'] = cert.get('issuer')
    except Exception:
        features['ssl_expires'] = None
        features['ssl_issuer'] = None

    # WHOIS (domain age detection)
    features['domain_age_days'] = None
    features['whois_registrar'] = None
    if whois_lookup:
        try:
            w = whois_lookup(host)
            created = w.creation_date
            if isinstance(created, list): 
                created = created[0]
            if created:
                # Handle both naive and timezone-aware datetimes
                if created.tzinfo:
                    age = (datetime.datetime.now(datetime.timezone.utc) - created).days
                else:
                    age = (datetime.datetime.now() - created).days
                features['domain_age_days'] = age
            features['whois_registrar'] = getattr(w, 'registrar', None)
        except Exception as e:
            # Silently fail, domain_age_days stays None
            pass

    # Detect redirects and meta-refresh
    try:
        redirect_info = check_redirects(u)
        features.update(redirect_info)
    except Exception:
        features['redirects'] = False
        features['redirect_count'] = 0
        features['redirect_chain'] = []
        features['final_url'] = u

    return features

def check_redirects(url: str, timeout: int = 6) -> dict:
    """Return redirect information: whether redirects, chain and final url.

    Uses requests to follow redirects (if available) and also checks for meta-refresh in HTML.
    """
    out = {'redirects': False, 'redirect_count': 0, 'redirect_chain': [], 'final_url': url, 'meta_refresh': None}
    if not requests:
        return out
    try:
        # Try HEAD without following redirects to detect immediate Location header
        resp = requests.head(url, allow_redirects=False, timeout=timeout)
        if resp.is_redirect or resp.status_code in (301,302,303,307,308):
            loc = resp.headers.get('Location')
            if loc:
                out['redirects'] = True
        # Now do GET with following redirects to capture the chain
        resp2 = requests.get(url, allow_redirects=True, timeout=timeout)
        chain = []
        # build chain from history
        for h in resp2.history:
            # prefer the Location header if present, otherwise the response url
            chain.append(h.headers.get('Location') or h.url)
        out['redirect_chain'] = chain + [resp2.url] if chain else ([resp2.url] if resp2.url != url else [])
        out['final_url'] = resp2.url
        out['redirect_count'] = len(resp2.history)
        out['redirects'] = out['redirect_count'] > 0 or out['redirects']

        # quick meta-refresh check (in case redirect happens client-side)
        content = resp2.text[:100000] if resp2 and resp2.text else ''
        m = None
        try:
            pattern = r'<meta[^>]+http-equiv\s*=\s*["\']?refresh["\']?[^>]*content\s*=\s*["\']?([^"\'>]+)'
            m = re.search(pattern, content, re.I)
        except Exception:
            m = None
        if m:
            out['meta_refresh'] = m.group(1)
            out['redirects'] = True
    except Exception:
        # network errors: leave defaults
        pass
    return out

def extract_html_content(url: str, timeout: int = 8, render_js: bool = False) -> dict:
    """Extract HTML content information: title, headings, description, images, links, etc."""
    out = {
        'title': None,
        'meta_description': None,
        'h1': [],
        'h2': [],
        'h3': [],
        'images_count': 0,
        'links_count': 0,
        'paragraphs_preview': [],
        'forms_count': 0,
        'scripts_count': 0,
        'stylesheets_count': 0,
        'language': None,
        'charset': None,
        # indicators for permission requests discovered in page scripts
        'requests_camera': False,
        'requests_microphone': False
    }
    
    if not requests or not BeautifulSoup:
        return out
    
    try:
        u = url if url.startswith('http') else 'http://' + url
        html = None

        # If requested, try rendering the page with Playwright to execute JS
        if render_js:
            try:
                from playwright.sync_api import sync_playwright
                with sync_playwright() as pw:
                    browser = pw.chromium.launch(headless=True)
                    context = browser.new_context()
                    page = context.new_page()
                    # Navigate and wait briefly for network to settle
                    page.goto(u, timeout=max(10000, timeout * 1000))
                    try:
                        page.wait_for_load_state('networkidle', timeout=min(10000, timeout * 1000))
                    except Exception:
                        # networkidle may time out on some pages, continue regardless
                        pass
                    html = page.content()
                    try:
                        page.close()
                    except Exception:
                        pass
                    try:
                        context.close()
                    except Exception:
                        pass
                    try:
                        browser.close()
                    except Exception:
                        pass
            except Exception:
                html = None

        # Fallback to simple GET when no rendered HTML obtained
        if not html:
            # Disable SSL verification to handle self-signed certs
            resp = requests.get(u, allow_redirects=True, timeout=timeout, verify=False)
            resp.raise_for_status()
            html = resp.text[:500000]  # limit to 500KB to avoid huge pages

        # Parse with BeautifulSoup using lxml if available, fallback to html.parser
        try:
            soup = BeautifulSoup(html, 'lxml')
        except Exception:
            soup = BeautifulSoup(html, 'html.parser')
        
        # Extract title
        title_tag = soup.find('title')
        if title_tag:
            out['title'] = title_tag.get_text(strip=True)
        
        # Extract meta description (try multiple meta tag variants)
        meta_desc = None
        # Try name="description"
        if not meta_desc:
            meta_desc = soup.find('meta', attrs={'name': 'description'})
        # Try property="og:description" (Open Graph)
        if not meta_desc:
            meta_desc = soup.find('meta', attrs={'property': 'og:description'})
        # Try property="description"
        if not meta_desc:
            meta_desc = soup.find('meta', {'property': re.compile('description', re.I)})
        
        if meta_desc:
            content = meta_desc.get('content') or meta_desc.get('value')
            if content:
                out['meta_description'] = content
        
        # Extract charset (try multiple variants)
        meta_charset = soup.find('meta', attrs={'charset': True})
        if not meta_charset:
            meta_charset = soup.find('meta', attrs={'http-equiv': re.compile('Content-Type', re.I)})
        if meta_charset:
            charset_val = meta_charset.get('charset') or meta_charset.get('content', '')
            if charset_val:
                out['charset'] = charset_val.split(';')[0].strip() if ';' in charset_val else charset_val
        
        # Extract language
        html_tag = soup.find('html')
        if html_tag:
            lang = html_tag.get('lang') or html_tag.get('xml:lang')
            if lang:
                out['language'] = lang.split('-')[0]  # Get language code (e.g., 'en' from 'en-US')
        
        # Extract headings safely
        try:
            for h1 in soup.find_all('h1', limit=5):
                text = h1.get_text(strip=True)
                if text and len(text) > 0:
                    out['h1'].append(text[:200])  # limit text length
        except:
            pass
        
        try:
            for h2 in soup.find_all('h2', limit=5):
                text = h2.get_text(strip=True)
                if text and len(text) > 0:
                    out['h2'].append(text[:200])
        except:
            pass
        
        try:
            for h3 in soup.find_all('h3', limit=3):
                text = h3.get_text(strip=True)
                if text and len(text) > 0:
                    out['h3'].append(text[:200])
        except:
            pass
        
        # Count media and interactive elements
        try:
            out['images_count'] = len(soup.find_all('img', limit=None))
        except:
            pass
        
        try:
            out['links_count'] = len(soup.find_all('a', limit=None))
        except:
            pass
        
        try:
            out['forms_count'] = len(soup.find_all('form'))
        except:
            pass
        
        try:
            out['scripts_count'] = len(soup.find_all('script'))
        except:
            pass
        
        try:
            stylesheets = soup.find_all('link', attrs={'rel': re.compile('stylesheet', re.I)})
            out['stylesheets_count'] = len(stylesheets)
        except:
            pass
        
        # Extract paragraph previews
        try:
            for p in soup.find_all('p', limit=10):
                text = p.get_text(strip=True)
                if text and len(text) > 30:  # only meaningful paragraphs
                    out['paragraphs_preview'].append(text[:150])
                if len(out['paragraphs_preview']) >= 3:
                    break
        except:
            pass

        # Detect JS API usage that requests camera/microphone access
        try:
            low = html.lower() if isinstance(html, str) else ''
            has_getusermedia = bool(re.search(r'getusermedia', low))
            has_mediadev = bool(re.search(r'navigator\.mediadevices', low))
            has_enumerate = bool(re.search(r'enumeratedevices', low))
            # If scripts reference getUserMedia or navigator.mediaDevices, assume they may request camera/mic
            if has_getusermedia or has_mediadev or has_enumerate:
                # check for explicit camera/microphone tokens nearby
                cam = bool(re.search(r'camera', low))
                mic = bool(re.search(r'microphone|mic', low))
                # fallback: if getUserMedia present but no explicit camera/mic words, mark both as possible
                if has_getusermedia or has_mediadev or has_enumerate:
                    if cam: out['requests_camera'] = True
                    if mic: out['requests_microphone'] = True
                    if not cam and not mic:
                        out['requests_camera'] = True
                        out['requests_microphone'] = True
        except Exception:
            pass
        
    except Exception as e:
        # Return partial data on error
        pass
    
    return out
