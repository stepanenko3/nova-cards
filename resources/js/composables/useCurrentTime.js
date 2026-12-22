import { ref, onBeforeUnmount } from "vue";

// "YYYY-MM-DD HH:MM:SS" in the given time zone (the sv-SE locale formats dates this way).
const pattern = /(\d{4}-\d{2}-\d{2}) (\d{2}:\d{2}:\d{2})/;

export const useCurrentTime = (timezone = null) => {
    const currentTime = ref(getDate(timezone));
    const iso = ref(format(timezone).match(pattern));

    const updateCurrentTime = () => {
        currentTime.value = getDate(timezone);
        iso.value = format(timezone).match(pattern);
    };

    const updateTimeInterval = setInterval(updateCurrentTime, 1000);

    onBeforeUnmount(() => {
        clearInterval(updateTimeInterval);
    });

    return {
        currentTime,
        iso,
    };
};

function format(timezone = null) {
    try {
        return new Date().toLocaleString("sv-SE", timezone ? { timeZone: timezone } : {});
    } catch (e) {
        return new Date().toLocaleString("sv-SE");
    }
}

// A Date whose local fields (getHours() etc.) show the wall-clock time in the given zone.
function getDate(timezone = null) {
    return new Date(format(timezone).replace(" ", "T"));
}
