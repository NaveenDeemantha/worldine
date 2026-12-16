import { ref } from 'vue';

function detectFestiveSeason() {
    const envFlag = import.meta.env.VITE_FESTIVE_SNOW;
    if (envFlag === 'false' || envFlag === '0') {
        return false;
    }
    if (envFlag === 'true' || envFlag === '1') {
        return true;
    }

    // Automatically active every year from December 1 through January 4
    // (disables starting January 5)
    const now = new Date();
    const month = now.getMonth(); // 0 = Jan, 11 = Dec
    const day = now.getDate();
    return month === 11 || (month === 0 && day < 5);
}

function getInitialSnowEnabled() {
    if (typeof window === 'undefined') {
        return false;
    }

    const prefersReducedMotion =
        window.matchMedia &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    return !prefersReducedMotion;
}

const isFestiveSeason = ref(detectFestiveSeason());
const snowEnabled = ref(getInitialSnowEnabled());

export function useFestiveSnow() {
    return {
        isFestiveSeason,
        snowEnabled,
    };
}
