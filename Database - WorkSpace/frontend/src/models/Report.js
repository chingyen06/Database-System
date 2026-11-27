export const REPORT_STATUS = {
  pending: '待受理',
  in_progress: '處理中',
  resolved: '已結案',
}

export function reportDate(value) {
  return new Date(value).toLocaleString('zh-TW')
}
