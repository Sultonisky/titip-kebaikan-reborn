import { z } from 'zod'

/** Shared Zod helpers — expand per form as features land. */
export const emailSchema = z.string().trim().email('Email tidak valid')

export const loginSchema = z.object({
  email: emailSchema,
  password: z.string().min(8, 'Password minimal 8 karakter'),
  remember: z.boolean().optional()
})

export type LoginInput = z.infer<typeof loginSchema>
