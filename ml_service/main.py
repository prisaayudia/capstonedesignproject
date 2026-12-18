from fastapi import FastAPI, HTTPException
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel, Field
from typing import List, Dict, Any, Optional
import uvicorn
from cluster_engine import perform_clustering
from forecast_engine import perform_forecasting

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
    k: int = Field(default=0, ge=0, le=5, description="Number of clusters K (0 for auto-silhouette, or 2 to 5)")
    campaigns: List[CampaignInput]

class HistoricalRecordInput(BaseModel):
    platform_code: str
    report_date: Optional[str] = ""
    spend: float = 0.0
    revenue: float = 0.0
    impressions: int = 0
    clicks: int = 0
    orders: int = 0
    duration_days: int = 1

class PlatformMetaInput(BaseModel):
    code: str
    name: str

class ForecastingRequest(BaseModel):
    planned_spend: float = Field(..., gt=0, description="Biaya iklan rencana (Rp)")
    platform: str = Field(default="all", description="all, gofood, grabfood, shopeefood")
    horizon_days: int = Field(default=30, ge=1, le=365, description="Durasi kampanye rencana dalam hari")
    net_margin: float = Field(default=0.45, gt=0, lt=1)
    roas_breakeven: float = Field(default=2.22, ge=1)
    platforms: Optional[List[PlatformMetaInput]] = None
    historical_records: List[HistoricalRecordInput] = Field(default_factory=list)

@app.get("/")
def read_root():
    return {
        "app": "Pasta Nafisa Ads Analytics ML Service",
        "status": "online",
        "algorithm": "K-Means Clustering & Log-Log Diminishing Returns Forecasting",
        "endpoints": ["/health", "/cluster", "/forecast", "/docs"]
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

@app.post("/forecast")
def forecast_budget(request: ForecastingRequest):
    try:
        payload = request.model_dump()
        return perform_forecasting(payload)
    except ValueError as ve:
        raise HTTPException(status_code=400, detail=str(ve))
    except Exception as e:
        raise HTTPException(status_code=500, detail=f"Internal Forecasting Error: {str(e)}")

if __name__ == "__main__":
    uvicorn.run("main:app", host="127.0.0.1", port=8001, reload=False)

