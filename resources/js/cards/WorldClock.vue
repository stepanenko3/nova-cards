<template>
    <NovaCardsCard
        class="flex flex-col items-center justify-center text-center"
        :heading="card.title || __('World Clock')"
    >
        <!-- w-full: the card centers its content, so a wider table was cut off on both sides. -->
        <div class="card-overflow w-full min-w-0">
            <table
                v-if="card.timezones.length > 0"
                class="w-full text-left table-collapse"
            >
                <tbody class="align-baseline">
                    <WorldClockTimer
                        v-for="timezone in card.timezones"
                        :timezone="timezone"
                    />
                </tbody>
            </table>
        </div>
    </NovaCardsCard>
</template>

<script setup lang="ts">
import { useLocalization } from "laravel-nova";

defineProps<{
    card: {
        title: string;
        timezones: string[];
    };
}>();

const { __ } = useLocalization();
</script>
