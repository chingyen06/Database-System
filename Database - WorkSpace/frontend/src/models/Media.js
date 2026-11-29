const YOUTUBE_ID = /^[\w-]{11}$/
const YOUTUBE_HOSTS = ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'www.youtube-nocookie.com']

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
    let source
    try {
      source = new URL(this.url)
    } catch {
      return null
    }

    const [, path, segment] = source.pathname.split('/')
    let id
    if (source.hostname === 'youtu.be') id = path
    else if (YOUTUBE_HOSTS.includes(source.hostname)) {
      id = path === 'watch' ? source.searchParams.get('v') : segment
    }

    return id && YOUTUBE_ID.test(id) ? id : null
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
