/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'

const loadState = vi.hoisted(() => vi.fn(() => ({ timezone: 'Europe/Berlin' })))
vi.mock('@nextcloud/initial-state', () => ({ loadState }))

const savePrimaryAccountProperty = vi.hoisted(() => vi.fn())
vi.mock('../../../service/PersonalInfo/PersonalInfoService.js', () => ({ savePrimaryAccountProperty }))

const handleError = vi.hoisted(() => vi.fn())
vi.mock('../../../utils/handlers.ts', () => ({ handleError }))

import NcTimezonePicker from '@nextcloud/vue/components/NcTimezonePicker'
import TimezoneSection from './TimezoneSection.vue'

describe('TimezoneSection', () => {
	const reload = vi.fn()

	beforeEach(() => {
		vi.stubGlobal('location', { ...window.location, reload })
	})

	afterEach(() => {
		vi.unstubAllGlobals()
		vi.clearAllMocks()
	})

	it('labels the input', () => {
		const wrapper = mount(TimezoneSection)

		const label = wrapper.get('label')
		expect(label.text()).toBe('Time zone')
		expect(wrapper.get('input').attributes('id')).toBe(label.attributes('for'))
	})

	it('saves the picked time zone and reloads the page', async () => {
		savePrimaryAccountProperty.mockResolvedValue({})
		const wrapper = mount(TimezoneSection)

		wrapper.getComponent(NcTimezonePicker).vm.$emit('update:modelValue', 'America/New_York')
		await flushPromises()

		expect(savePrimaryAccountProperty).toHaveBeenCalledExactlyOnceWith('timezone', 'America/New_York')
		expect(reload).toHaveBeenCalledOnce()
		expect(handleError).not.toHaveBeenCalled()
	})

	it('shows an error and keeps the old time zone if saving fails', async () => {
		const error = new Error('Forbidden')
		savePrimaryAccountProperty.mockRejectedValue(error)
		const wrapper = mount(TimezoneSection)

		wrapper.getComponent(NcTimezonePicker).vm.$emit('update:modelValue', 'America/New_York')
		await flushPromises()

		expect(handleError).toHaveBeenCalledExactlyOnceWith(error, 'Unable to update time zone')
		expect(wrapper.getComponent(NcTimezonePicker).props('modelValue')).toBe('Europe/Berlin')
		expect(reload).not.toHaveBeenCalled()
	})
})
