// reCAPTCHA v3, loaded on first use so pages and visitors that never submit a form skip Google's script.
let loading = null

function load(siteKey) {
    loading ??= new Promise((resolve, reject) => {
        const script = document.createElement('script')
        script.src = `https://www.google.com/recaptcha/api.js?render=${encodeURIComponent(siteKey)}`
        script.async = true
        script.onload = () => window.grecaptcha.ready(resolve)
        script.onerror = () => {
            script.remove()
            loading = null
            reject(new Error('reCAPTCHA could not be loaded'))
        }
        document.head.append(script)
    })
    return loading
}

export function preloadRecaptcha(siteKey) {
    if (siteKey) load(siteKey).catch(() => {})
}

/** A fresh token for action ('' when reCAPTCHA is off or blocked; the server then refuses it). Tokens expire in 2 minutes. */
export async function recaptchaToken(siteKey, action) {
    if (!siteKey) return ''
    try {
        await load(siteKey)
        return await window.grecaptcha.execute(siteKey, { action })
    } catch {
        return ''
    }
}
