from fastapi import FastAPI
from pydantic import BaseModel
from sentence_transformers import SentenceTransformer
import numpy as np

app = FastAPI(title='SecureSight Semantic Service')

class Pair(BaseModel):
    a: str
    b: str

model = SentenceTransformer('sentence-transformers/paraphrase-multilingual-MiniLM-L12-v2')

def cosine(a: np.ndarray, b: np.ndarray) -> float:
    if a is None or b is None: return 0.0
    na = np.linalg.norm(a)
    nb = np.linalg.norm(b)
    if na == 0 or nb == 0: return 0.0
    return float(np.dot(a, b) / (na * nb))

@app.post('/similarity')
def similarity(p: Pair):
    ta = p.a or ''
    tb = p.b or ''
    emb_a = model.encode(ta, convert_to_numpy=True)
    emb_b = model.encode(tb, convert_to_numpy=True)
    sim = cosine(emb_a, emb_b)
    return {'similarity': sim}

@app.get('/health')
def health():
    return {'status':'ok'}
