import { type WordLimitResource as WordLimit } from '@/types/api/generated'

/** The group's word limit, as read from its instruction. */
export function wordLimitText(wordLimit: WordLimit | null): string {
  if (wordLimit === null) return 'Không có giới hạn từ.'
  const words = `Tối đa ${String(wordLimit.maxWords)} từ`
  return wordLimit.allowsNumber ? `${words} và/hoặc một số.` : `${words}.`
}
