const YOUTUBE_ID = /(?:youtu\.be\/|v=|embed\/)([\w-]{11})/

export class Media {
  constructor(data) {
    this.type = String(data.type ?? '').toLowerCase()
    this.url = data.url
    this.order = data.url_no ?? 0
  }

  get isVideo() {
    return ['video', 'vedio'].includes(this.type)
  }

  get youtubeId() {
    return this.url.match(YOUTUBE_ID)?.[1] ?? null
  }

  get embedUrl() {
    return this.youtubeId
      ? `https://www.youtube.com/embed/${this.youtubeId}?autoplay=1&rel=0`
      : this.url
  }

  get thumbnail() {
    if (!this.isVideo) return this.url
    return this.youtubeId ? `https://img.youtube.com/vi/${this.youtubeId}/hqdefault.jpg` : ''
  }
}
