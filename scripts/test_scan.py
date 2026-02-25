import json
import requests

url = 'http://127.0.0.1:8000/api/scan'
for target in ['https://example.com', 'http://httpbin.org/redirect/1']:
    print('Scanning', target)
    try:
        r = requests.post(url, json={'url': target}, timeout=25)
        print('Status:', r.status_code)
        try:
            print(json.dumps(r.json(), indent=2))
        except Exception:
            print(r.text)
    except Exception as e:
        print('Error:', e)
    print('---')
