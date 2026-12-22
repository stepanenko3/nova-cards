<template>
    <tr>
        <td class="py-2 pr-2 font-bold break-words" :title="props.timezone">
            {{ city }}
        </td>
        <td class="p-2 whitespace-nowrap">
            {{ iso[2] || "-" }}
        </td>
        <td class="p-2">
            <Icon
                class="text-primary-500"
                :name="isDayTime(currentTime) ? 'sun' : 'moon'"
            ></Icon>
        </td>
    </tr>
</template>

<script setup lang="ts">
import { Icon } from "laravel-nova-ui";
import { useCurrentTime } from "../composables/useCurrentTime";

const props = defineProps<{
    timezone: string;
}>();

const { currentTime, iso } = useCurrentTime(props.timezone);

// "America/New_York" -> "New York"; the full name is in the tooltip.
const city = props.timezone.split("/").pop().replace(/_/g, " ");

function isDayTime(date) {
    const hours = date.getHours();

    return hours > 6 && hours < 20;
}
</script>
