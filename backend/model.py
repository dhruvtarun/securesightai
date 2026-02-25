from typing import Dict

# Trusted registrars (reduce suspicion)
TRUSTED_REGISTRARS = {
    'national informatics centre', 'verisign', 'icann', 'godaddy', 
    'namecheap', 'google', 'amazon', 'microsoft', 'apple', 'facebook'
}

def score_url(features: Dict) -> int:
    # Combined rule + reputation + WHOIS scoring (0-100)
    score = 0

    # Length
    if features.get('length', 0) > 75:
        score += 20
    elif features.get('length', 0) > 45:
        score += 8

    # Subdomains
    if features.get('subdomain_count', 0) >= 3:
        score += 12

    # Suspicious TLD
    if features.get('suspicious_tld'):
        score += 15

    # IP in URL
    if features.get('ip_in_url'):
        score += 20

    # Suspicious file ext
    if features.get('suspicious_ext'):
        score += 15

    # @ symbol
    if features.get('at_symbol'):
        score += 10

    # Hyphens/digits
    score += min(features.get('count_hyphens', 0) * 2, 10)
    score += min(features.get('count_digits', 0) // 3, 8)

    # WHOIS-based reputation
    age = features.get('domain_age_days')
    if age is not None:
        if age < 7:
            score += 25  # Very new domain = suspicious
        elif age < 30:
            score += 18
        elif age < 60:
            score += 12
        elif age < 365:
            score += 8
        elif age > 3650:  # 10+ years old = trusted
            score = max(0, score - 8)
    
    # Check registrar reputation
    registrar = features.get('whois_registrar', '').lower() if features.get('whois_registrar') else ''
    if registrar and any(tr in registrar for tr in TRUSTED_REGISTRARS):
        score = max(0, score - 10)  # Bonus for trusted registrars
    
    # SSL missing = suspicious
    if not features.get('has_https'):
        score += 12

    if score > 100:
        score = 100
    if score < 0:
        score = 0
    return int(score)

def decision_from_score(score: int) -> str:
    if score <= 30:
        return 'Safe'
    if score <= 60:
        return 'Suspicious'
    return 'Phishing'
