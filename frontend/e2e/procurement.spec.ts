import { expect, test } from '@playwright/test'
import fs from 'fs'
import path from 'path'
import { inventoryItemSchema, purchaseRequisitionSchema, warehouseSchema } from '../src/lib/contracts/procurement'
import { LaravelEnvelopeSchema } from '../src/lib/contracts/shared'
import { z } from 'zod'

test('creates a real pharmacy reorder requisition and renders it in procurement', async ({ page }) => {
  await page.goto('/')
  const fixture = JSON.parse(fs.readFileSync(path.join(__dirname, 'e2e_user.json'), 'utf8')) as { runId: string }
  const itemsResponse = await page.request.get('/api/inventory/items?per_page=100')
  expect(itemsResponse.status()).toBe(200)
  const itemsEnvelope: unknown = await itemsResponse.json()
  const parsedItemsEnvelope = LaravelEnvelopeSchema(z.array(inventoryItemSchema)).safeParse(itemsEnvelope)
  expect(parsedItemsEnvelope.success, parsedItemsEnvelope.success ? '' : JSON.stringify(parsedItemsEnvelope.error.issues)).toBe(true)
  if (!parsedItemsEnvelope.success) return
  expect(parsedItemsEnvelope.data.data.some((item) => item.name === `${fixture.runId} Inventory Item`)).toBe(true)
  const parsedItem = inventoryItemSchema.safeParse(parsedItemsEnvelope.data.data.find((item) => item.name === `${fixture.runId} Inventory Item`))
  expect(parsedItem.success, parsedItem.success ? '' : JSON.stringify(parsedItem.error.issues)).toBe(true)
  const warehousesResponse = await page.request.get('/api/inventory/warehouses?per_page=100')
  expect(warehousesResponse.status()).toBe(200)
  const warehousesEnvelope: unknown = await warehousesResponse.json()
  const parsedWarehousesEnvelope = LaravelEnvelopeSchema(z.array(warehouseSchema)).safeParse(warehousesEnvelope)
  expect(parsedWarehousesEnvelope.success, parsedWarehousesEnvelope.success ? '' : JSON.stringify(parsedWarehousesEnvelope.error.issues)).toBe(true)
  if (!parsedWarehousesEnvelope.success) return
  const parsedWarehouse = warehouseSchema.safeParse(parsedWarehousesEnvelope.data.data.find((item) => item.name === `${fixture.runId} Warehouse`))
  expect(parsedWarehouse.success, parsedWarehouse.success ? '' : JSON.stringify(parsedWarehouse.error.issues)).toBe(true)
  const menuToggle = page.getByRole('button', { name: /Toggle menu/i })
  if (await menuToggle.isVisible()) await menuToggle.click()
  await page.getByRole('navigation').getByRole('button', { name: /Pharmacy/ }).click()
  await page.getByTestId('pharmacy-create-requisition').click()

  const dialog = page.getByRole('dialog')
  await expect(dialog).toBeVisible()
  const selects = dialog.getByRole('combobox')
  await selects.nth(0).click()
  await page.getByRole('option', { name: new RegExp(`${fixture.runId} Inventory Item`) }).click()
  await selects.nth(1).click()
  await page.getByRole('option', { name: new RegExp(`${fixture.runId} Warehouse`) }).click()
  await selects.nth(2).click()
  await page.getByRole('option', { name: 'Urgent' }).click()
  const createResponsePromise = page.waitForResponse(
    (response) => response.url().includes('/api/procurement/requisitions') && response.request().method() === 'POST',
  )
  await dialog.getByRole('button', { name: 'Submit Requisition' }).click()
  const createResponse = await createResponsePromise
  const createBody: unknown = await createResponse.json()
  expect(createResponse.status(), JSON.stringify(createBody)).toBe(201)
  const parsedCreateEnvelope = LaravelEnvelopeSchema(purchaseRequisitionSchema).safeParse(createBody)
  expect(parsedCreateEnvelope.success, parsedCreateEnvelope.success ? '' : JSON.stringify(parsedCreateEnvelope.error.issues)).toBe(true)
  if (!parsedCreateEnvelope.success) return
  await expect(dialog).toBeHidden({ timeout: 30000 })

  if (await menuToggle.isVisible()) await menuToggle.click()
  await page.getByRole('navigation').getByRole('button', { name: 'Procurement & Inventory' }).click()
  await page.getByRole('tab', { name: 'Requisitions' }).click()
  await expect(page.getByText(parsedCreateEnvelope.data.data.requisition_number, { exact: true })).toBeVisible()
  expect(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth)).toBe(true)
})
