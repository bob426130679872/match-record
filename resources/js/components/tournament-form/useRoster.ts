import {
    computed,
    inject,
    provide,
    type ComputedRef,
    type InjectionKey,
} from 'vue';

/** 賽事的參賽選手名單：表單最上層提供，填每一點「我方選手」時拿來選 */
const KEY: InjectionKey<ComputedRef<string[]>> = Symbol('tournament-roster');

export function provideRoster(roster: () => string[]) {
    provide(
        KEY,
        computed(() => roster().filter((name) => name.trim() !== '')),
    );
}

export function useRoster(): ComputedRef<string[]> {
    return inject(
        KEY,
        computed(() => []),
    );
}
