import { expect, test, type Page, type Route } from '@playwright/test'
import type { CampaignCategory, CampaignRecord } from '../../app/types/campaigns'
import type { UserSession } from '../../app/types/auth'

const superAdmin: UserSession = {
  id: 1,
  name: 'Sample Super Admin',
  email: 'super-admin@example.com',
  roles: ['super_admin'],
  permissions: [],
  status: 'active',
  is_active: true
}

const category: CampaignCategory = {
  id: 1,
  slug: 'santunan',
  name: 'Santunan',
  description: null
}

function campaignRecord(id: number, name: string, slug: string): CampaignRecord {
  return {
    id,
    slug,
    name,
    address: null,
    description: 'Keterangan kampanye contoh untuk pengujian.',
    goal: null,
    requirements: [],
    category,
    status: 'active',
    is_active: true,
    is_featured: false,
    expires_at: null,
    completion_reason: null,
    completed_at: null,
    financials: {
      target_amount: '2500000.00',
      collected_amount: null,
      disbursed_amount: '0.00',
      operational_amount: '0.00',
      volunteer_amount: '0.00'
    },
    created_at: '2026-12-15T00:00:00.000000Z',
    updated_at: '2026-12-15T00:00:00.000000Z'
  }
}

function paginated(campaigns: CampaignRecord[]) {
  return {
    data: campaigns,
    meta: {
      current_page: 1,
      last_page: 1,
      per_page: 15,
      total: campaigns.length
    }
  }
}

async function fulfillJson(route: Route, body: unknown, status = 200): Promise<void> {
  await route.fulfill({
    status,
    contentType: 'application/json',
    body: JSON.stringify(body)
  })
}

async function installCampaignMocks(page: Page): Promise<{ campaigns: CampaignRecord[] }> {
  const state = {
    campaigns: [campaignRecord(1, 'Sample Kampanye Awal', 'sample-kampanye-awal')]
  }

  await page.route('**/api/v1/**', async (route) => {
    const url = new URL(route.request().url())
    const method = route.request().method()

    if (url.pathname.endsWith('/auth/user')) {
      await fulfillJson(route, { data: superAdmin })
      return
    }

    if (url.pathname.endsWith('/operator/campaign-categories')) {
      await fulfillJson(route, { data: [category] })
      return
    }

    if (url.pathname.endsWith('/operator/campaigns') && method === 'POST') {
      const created = campaignRecord(2, 'Sample Kampanye Baru', 'sample-kampanye-baru')
      state.campaigns.unshift(created)
      await fulfillJson(route, { data: created }, 201)
      return
    }

    if (url.pathname.endsWith('/operator/campaigns') && method === 'GET') {
      await fulfillJson(route, paginated(state.campaigns))
      return
    }

    await fulfillJson(route, { ok: true })
  })

  return state
}

test('super admin can access campaign management without catalog permissions', async ({ page }) => {
  await installCampaignMocks(page)
  await page.goto('/dashboard/campaigns')

  await expect(page.getByRole('button', { name: 'Tambah' }).first()).toBeVisible()
  await expect(page.getByText('Sample Kampanye Awal', { exact: true })).toBeVisible()
})

test('operator can create a campaign from the dashboard', async ({ page }) => {
  const state = await installCampaignMocks(page)
  await page.goto('/dashboard/campaigns')
  await page.getByRole('button', { name: 'Tambah' }).first().click()

  await page.getByLabel('Nama kampanye').fill('Sample Kampanye Baru')
  await page.getByLabel('Target dana (Rupiah)').fill('2500000')
  await page.getByLabel('Deskripsi').fill('Keterangan kampanye baru untuk pengujian.')
  await page.getByRole('button', { name: 'Tambah' }).last().click()

  await expect.poll(() => state.campaigns.length).toBe(2)
  await expect(page.getByText('Sample Kampanye Baru', { exact: true })).toBeVisible()
})

test('a late response cannot replace results for the latest search', async ({ page }) => {
  let releaseOldResponse: () => void = () => {}
  let announceOldRequest: () => void = () => {}
  const oldResponseGate = new Promise<void>((resolve) => {
    releaseOldResponse = resolve
  })
  const oldRequestStarted = new Promise<void>((resolve) => {
    announceOldRequest = resolve
  })

  await page.route('**/api/v1/**', async (route) => {
    const url = new URL(route.request().url())
    if (url.pathname.endsWith('/auth/user')) {
      await fulfillJson(route, { data: superAdmin })
      return
    }
    if (url.pathname.endsWith('/operator/campaign-categories')) {
      await fulfillJson(route, { data: [category] })
      return
    }
    if (!url.pathname.endsWith('/operator/campaigns')) {
      await fulfillJson(route, { ok: true })
      return
    }

    const search = url.searchParams.get('search')
    if (search === 'old') {
      announceOldRequest()
      await oldResponseGate
      await fulfillJson(route, paginated([
        campaignRecord(2, 'Sample Hasil Pencarian Lama', 'sample-hasil-lama')
      ]))
      return
    }

    const result = search === 'new'
      ? campaignRecord(3, 'Sample Hasil Pencarian Baru', 'sample-hasil-baru')
      : campaignRecord(1, 'Sample Kampanye Awal', 'sample-kampanye-awal')
    await fulfillJson(route, paginated([result]))
  })

  await page.goto('/dashboard/campaigns')
  const searchInput = page.getByRole('textbox', { name: 'Cari kampanye' })
  await searchInput.fill('old')
  await oldRequestStarted
  await searchInput.fill('new')

  await expect(page.getByText('Sample Hasil Pencarian Baru', { exact: true })).toBeVisible()
  releaseOldResponse()
  await expect(page.getByText('Sample Hasil Pencarian Lama', { exact: true })).toHaveCount(0)
  await expect(page.getByText('Sample Hasil Pencarian Baru', { exact: true })).toBeVisible()
})
