export const REDIRECT_PARAM = 'redirect'

/**
 * Where to go after login. Only same-app paths are accepted, so a crafted
 * ?redirect=https://evil.example (or //evil.example) cannot send the learner off-site.
 */
export function safeRedirectPath(value: string | null): string {
  if (
    value === null ||
    !value.startsWith('/') ||
    value.startsWith('//') ||
    value.startsWith('/\\')
  ) {
    return '/'
  }
  return value
}

export function loginPathFor(currentPath: string): string {
  return currentPath === '/'
    ? '/login'
    : `/login?${REDIRECT_PARAM}=${encodeURIComponent(currentPath)}`
}
