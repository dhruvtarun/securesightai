import json
import requests

url = 'http://127.0.0.1:8001/api/scan'
# Test with a simple website
target = 'https://www.example.org'

print('Scanning', target)
try:
    r = requests.post(url, json={'url': target}, timeout=30)
    print('Status:', r.status_code)
    try:
        data = r.json()
        # Display full response for debugging
        print(json.dumps(data, indent=2))
    except Exception as e:
        print('Error parsing JSON:', e)
        print('Response text:', r.text[:500])
except Exception as e:
    print('Request Error:', e)
