export type ClassValue = string | false | null | undefined

/**
 * Join class names, skipping falsy values. Variants are designed not to conflict,
 * so no class merging is needed.
 */
export function cx(...classes: ClassValue[]): string {
  return classes
    .filter((value): value is string => typeof value === 'string' && value !== '')
    .join(' ')
}
