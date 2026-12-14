import { describe, expect, it } from 'vitest'
import { loginSchema } from '../../app/utils/validation'

describe('loginSchema', () => {
  it('accepts a valid email and password', () => {
    const parsed = loginSchema.parse({
      email: 'user.test@example.com',
      password: 'password123'
    })

    expect(parsed.email).toBe('user.test@example.com')
  })

  it('rejects a short password', () => {
    const result = loginSchema.safeParse({
      email: 'user.test@example.com',
      password: 'short'
    })

    expect(result.success).toBe(false)
  })
})
