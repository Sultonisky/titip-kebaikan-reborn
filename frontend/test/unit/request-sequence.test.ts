import { describe, expect, it } from 'vitest'
import { createRequestSequence } from '../../app/utils/request-sequence'

describe('createRequestSequence', () => {
  it('marks earlier requests stale when a newer request starts', () => {
    const requests = createRequestSequence()
    const earlier = requests.next()
    const latest = requests.next()

    expect(requests.isCurrent(earlier)).toBe(false)
    expect(requests.isCurrent(latest)).toBe(true)
  })
})
