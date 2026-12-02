from fastapi import FastAPI, HTTPException
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel, Field
from typing import List, Dict, Any, Optional
import uvicorn
from cluster_engine import perform_clustering

app = FastAPI(
    title="Pasta Nafisa Ads Analytics - ML Service",
    description="K-Means Clustering and Machine Learning API for Multi-Channel Ad Performance",
    version="1.0.0"
)

# Allow requests from local Laravel application
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

class CampaignInput(BaseModel):
    campaign_id: int
    campaign_code: Optional[str] = ""
    name: Optional[str] = ""
    platform: Optional[str] = ""
    spend: float = 0.0
    revenue: float = 0.0
    impressions: int = 0
    clicks: int = 0
    orders: int = 0
    ctr: Optional[float] = 0.0
    cpc: Optional[float] = 0.0
    cpr: Optional[float] = 0.0
    roas: Optional[float] = 0.0

class ClusteringRequest(BaseModel):
    k: int = Field(default=3, ge=2, le=6, description="Number of clusters K (2 to 6)")
    campaigns: List[CampaignInput]

@app.get("/")
def read_root():
    return {
        "app": "Pasta Nafisa Ads Analytics ML Service",
        "status": "online",
        "algorithm": "K-Means Clustering with StandardScaler",
        "endpoints": ["/health", "/cluster", "/docs"]
    }

@app.get("/health")
def health_check():
    return {
        "status": "healthy",
        "service": "Pasta Nafisa ML Service",
        "ready": True
    }

@app.post("/cluster")
def cluster_campaigns(request: ClusteringRequest):
    try:
        campaign_dicts = [c.model_dump() for c in request.campaigns]
        result = perform_clustering(campaign_dicts, k=request.k)
        return result
    except ValueError as ve:
        raise HTTPException(status_code=400, detail=str(ve))
    except Exception as e:
        raise HTTPException(status_code=500, detail=f"Internal Clustering Error: {str(e)}")

if __name__ == "__main__":
    uvicorn.run("main:app", host="127.0.0.1", port=8001, reload=False)

