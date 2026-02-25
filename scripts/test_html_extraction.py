import json
import requests

url = 'http://127.0.0.1:8000/api/scan'
# Test with a website that has more content
test_urls = ['https://www.python.org', 'https://www.wikipedia.org']

for target in test_urls:
    print('Scanning', target)
    try:
        r = requests.post(url, json={'url': target}, timeout=30)
        print('Status:', r.status_code)
        try:
            data = r.json()
            # Display only html_content for brevity
            print('HTML Content Extracted:')
            print(json.dumps(data.get('html_content'), indent=2))
        except Exception:
            print(r.text)
    except Exception as e:
        print('Error:', e)
    print('---')
