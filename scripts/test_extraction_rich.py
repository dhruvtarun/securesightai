import json
import requests

url = 'http://127.0.0.1:8001/api/scan'
# Test with websites that have more content
test_urls = ['https://httpbin.org', 'https://www.example.com']

for target in test_urls:
    print(f'\nScanning {target}')
    try:
        r = requests.post(url, json={'url': target}, timeout=30)
        print('Status:', r.status_code)
        try:
            data = r.json()
            hc = data.get('html_content', {})
            print('Title:', hc.get('title'))
            print('H1s:', len(hc.get('h1', [])), hc.get('h1', [])[:2])
            print('H2s:', len(hc.get('h2', [])))
            print('Images:', hc.get('images_count'))
            print('Links:', hc.get('links_count'))
            print('Paragraphs:', len(hc.get('paragraphs_preview', [])))
            print('Language:', hc.get('language'))
        except Exception as e:
            print('Parse error:', e)
    except Exception as e:
        print('Request Error:', e)
