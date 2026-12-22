<template>
    <div
        v-if="card.withoutCardStyles"
        ref="content"
        class="h-full"
        :class="cardClassList"
        v-html="card.content"
    ></div>
    <NovaCardsCard v-else :class="cardClassList">
        <div ref="content" v-html="card.content"></div>
    </NovaCardsCard>
</template>

<script setup lang="ts">
import { computed, nextTick, onMounted, ref, watch } from "vue";

const props = defineProps<{
    card: {
        content: string;
        center?: boolean;
        forceFullWidth?: boolean;
        withoutCardStyles?: boolean;
    };
}>();

const content = ref<HTMLElement | null>(null);

const cardClassList = computed(() => {
    let classes = "";

    if (props.card.center) {
        classes += " flex flex-col justify-center text-center";
    }
    return classes;
});

// v-html inserts <script> tags without running them. The content comes from the
// card's PHP definition, so re-create each script to run it like a normal page would.
function runScripts() {
    content.value?.querySelectorAll("script").forEach((original) => {
        const script = document.createElement("script");

        Array.from(original.attributes).forEach((attribute) =>
            script.setAttribute(attribute.name, attribute.value)
        );
        script.text = original.text;
        original.replaceWith(script);
    });
}

onMounted(runScripts);

watch(
    () => props.card.content,
    () => nextTick(runScripts)
);
</script>
