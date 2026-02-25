from fastapi import FastAPI, HTTPException
from pydantic import BaseModel
from fastapi.middleware.cors import CORSMiddleware
import uvicorn
from backend.feature_extractor import extract_features, extract_html_content
from backend.model import score_url, decision_from_score

app = FastAPI(title='Secure SightAi API')
# For local development allow all origins (disable credentials when using "*").
# In production restrict `allow_origins` to the app's actual origins and set
# `allow_credentials=True` only if needed.
app.add_middleware(CORSMiddleware, allow_origins=["*"], allow_credentials=False, allow_methods=["*"], allow_headers=["*"])

class ScanRequest(BaseModel):
    url: str
    html: str = None
    render_js: bool = False

@app.get('/api/health')
def health():
    return {'status':'ok'}

@app.post('/api/scan')
def scan(req: ScanRequest):
    try:
        features = extract_features(req.url)
        score = score_url(features)
        decision = decision_from_score(score)
        # Fetch and extract HTML content information (optionally render JS)
        html_content = extract_html_content(req.url, render_js=req.render_js)
        return {'url': req.url, 'score': int(score), 'decision': decision, 'features': features, 'html_content': html_content}
    except Exception as e:
        raise HTTPException(status_code=500, detail=str(e))

if __name__ == '__main__':
    uvicorn.run('backend.main:app', host='0.0.0.0', port=8000, reload=True)
