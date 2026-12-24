<!--
  - SPDX-FileCopyrightText: 2025 Nextcloud GmbH and Nextcloud contributors
  - SPDX-License-Identifier: AGPL-3.0-or-later
-->

<script setup lang="ts">
import { loadState } from '@nextcloud/initial-state'
import { t } from '@nextcloud/l10n'
import { ref } from 'vue'
import NcTimezonePicker from '@nextcloud/vue/components/NcTimezonePicker'
import { ACCOUNT_SETTING_PROPERTY_ENUM } from '../../../constants/AccountPropertyConstants.ts'
import { savePrimaryAccountProperty } from '../../../service/PersonalInfo/PersonalInfoService.js'
import { handleError } from '../../../utils/handlers.ts'

const { timezone: currentTimezone } = loadState<{ timezone: string }>('settings', 'personalInfoParameters')

const inputId = `account-setting-${ACCOUNT_SETTING_PROPERTY_ENUM.TIMEZONE}`

const timezone = ref(currentTimezone)

/**
 * @param newTimezone The time zone picked in the select, the page reloads with it
 */
async function updateTimezone(newTimezone: string): Promise<void> {
	try {
		await savePrimaryAccountProperty(ACCOUNT_SETTING_PROPERTY_ENUM.TIMEZONE, newTimezone)
		timezone.value = newTimezone
		window.location.reload()
	} catch (error) {
		handleError(error, t('settings', 'Unable to update time zone'))
	}
}
</script>

<template>
	<section class="timezone-section">
		<h3 class="timezone-section__heading">
			<label :for="inputId">{{ t('settings', 'Time zone') }}</label>
		</h3>

		<NcTimezonePicker
			:modelValue="timezone"
			class="timezone-section__picker"
			:inputId="inputId"
			labelOutside
			@update:modelValue="updateTimezone" />
	</section>
</template>

<style scoped lang="scss">
.timezone-section {
	padding: 6px 0;

	&__heading {
		margin: 0 0 2px;
		font-size: 16px;
		font-weight: bold;
	}

	&__picker {
		width: 100%;
	}
}
</style>
