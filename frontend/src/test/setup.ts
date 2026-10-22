import '@testing-library/jest-dom/vitest'
import { cleanup } from '@testing-library/react'
import { afterEach } from 'vitest'

// jsdom has <dialog> but not its modal methods.
const dialogPrototype = HTMLDialogElement.prototype
if (!('showModal' in dialogPrototype)) {
  Object.defineProperty(dialogPrototype, 'showModal', {
    value(this: HTMLDialogElement) {
      this.open = true
    },
  })
}
if (!('close' in dialogPrototype)) {
  Object.defineProperty(dialogPrototype, 'close', {
    value(this: HTMLDialogElement) {
      this.open = false
    },
  })
}

afterEach(() => {
  cleanup()
  // Each test starts without session cookies.
  for (const cookie of document.cookie.split('; ')) {
    const name = cookie.split('=')[0]
    if (name !== undefined && name !== '') {
      document.cookie = `${name}=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/`
    }
  }
})
