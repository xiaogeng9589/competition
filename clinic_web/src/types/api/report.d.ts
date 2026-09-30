declare namespace Api {
  namespace Report {
    // 疾病排名项
    interface DiseaseRankingItem {
      disease_name: string
      count: number
    }

    // 疾病排名响应
    interface DiseaseRankingResponse {
      period: string
      start_date: string
      end_date: string
      list: DiseaseRankingItem[]
      total_count: number
      growth_rate: number
    }
  }
}
