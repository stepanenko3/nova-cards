<template>
    <NovaCardsCard class="h-auto flex items-center p-4">
        <div class="flex flex-wrap items-center justify-between gap-4 flex-grow">
            <div class="flex items-center space-x-4 min-w-0">
                <div v-if="card.avatar" class="flex-shrink-0">
                    <img
                        class="mx-auto h-20 w-20 rounded-full"
                        :src="card.avatar_url"
                        :alt="card.user_name"
                    />
                </div>
                <div
                    v-else
                    class="flex-shrink-0 text-3xl h-20 w-20 rounded-full bg-primary-500 tracking-wide text-white flex items-center justify-center"
                >
                    {{ getInitials(card.user_name) }}
                </div>
                <div class="text-left min-w-0 break-words">
                    <p
                        class="text-sm font-medium text-gray-600 dark:text-gray-400"
                    >
                        {{ card.message ?? __("Welcome back,") }}
                    </p>
                    <p class="font-bold text-xl">
                        {{ card.user_name }}
                    </p>
                    <p
                        v-if="card.user_title"
                        class="text-sm font-medium text-gray-600 dark:text-gray-400"
                    >
                        {{ card.user_title }}
                    </p>
                    <dl
                        v-if="card.verified"
                        class="mt-6 flex flex-col mt-1 flex-row flex-wrap"
                    >
                        <dt class="sr-only">
                            {{ card.verified_text ?? __("Verified Account") }}
                        </dt>
                        <dd
                            class="mt-3 flex justify-center text-sm text-gray-500 dark:text-gray-300 font-medium mr-6 mt-1 capitalize"
                        >
                            <svg
                                xmlns="http://www.w3.org/2000/svg"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke-width="1.5"
                                stroke="currentColor"
                                class="flex-shrink-0 mr-1.5 h-5 w-5 text-green-400 dark:text-green-500"
                                aria-hidden="true"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                />
                            </svg>
                            {{ card.verified_text ?? __("Verified Account") }}
                        </dd>
                    </dl>
                </div>
            </div>
            <div v-if="card.buttons.length > 0" class="space-y-4 flex flex-col">
                <!-- Nova 5 has no OutlineButtonInertiaLink: InertiaButton is its outline link-button. -->
                <template v-for="button in card.buttons" :key="button.name">
                    <a
                        v-if="isExternal(button.target)"
                        :href="button.target"
                        class="focus:outline-none ring-primary-200 dark:ring-gray-600 focus:ring-2 rounded border-2 border-gray-200 dark:border-gray-500 hover:border-primary-500 active:border-primary-400 dark:hover:border-gray-400 dark:active:border-gray-300 bg-white dark:bg-transparent text-primary-500 dark:text-gray-400 px-3 h-9 inline-flex items-center justify-center font-bold"
                    >
                        {{ button.name }}
                    </a>
                    <InertiaButton
                        v-else
                        variant="outline"
                        class="justify-center"
                        :href="button.target"
                    >
                        {{ button.name }}
                    </InertiaButton>
                </template>
            </div>
        </div>

        <div
            v-if="card.stats"
            class="border-t border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/25 grid grid-cols-1 divide-y divide-gray-200 dark:divide-gray-700 grid-cols-3 divide-y-0 divide-x"
        >
            <div
                v-for="stat in card.stats"
                :key="stat.label"
                class="px-6 py-3 text-sm font-medium text-center"
            >
                <span class="text-gray-900 dark:text-gray-300">
                    {{ stat.value }}
                </span>
                <span class="text-gray-600 dark:text-gray-400">
                    {{ stat.label }}
                </span>
            </div>
        </div>
    </NovaCardsCard>
</template>

<script setup lang="ts">
import { defineProps } from "vue";
import { useLocalization } from "laravel-nova";

const { __ } = useLocalization();

defineProps<{
    card: {
        avatar: boolean;
        avatar_url: string;
        user_name: string;
        message: string;
        user_title: string;
        verified: boolean;
        verified_text: string;
        buttons: { name: string; target: string }[];
        stats: { value: string; label: string }[];
    };
}>();

// Another site (or mailto:, tel:) is a normal link; an Inertia visit would fail there.
function isExternal(target: string) {
    if (!/^[a-z][a-z0-9+.-]*:/i.test(target) && !target.startsWith("//")) {
        return false;
    }

    try {
        return new URL(target, window.location.href).origin !== window.location.origin;
    } catch {
        return true;
    }
}

function getInitials(name) {
    return name
        .match(/(\b\S)?/g)
        .join("")
        .match(/(^\S|\S$)?/g)
        .join("")
        .toUpperCase();
}
</script>
