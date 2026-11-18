import { usePage } from '@inertiajs/vue3';
import {
    computed,
    inject,
    provide,
    type ComputedRef,
    type InjectionKey,
} from 'vue';

/**
 * 表單裡「我有出賽」「我方選手」指的是賽事建立者。共編者編輯別人的賽事時，
 * 要顯示建立者的名字，不能用登入者的名字。
 */
export type TournamentOwner = { name: string; isMe: boolean };

const KEY: InjectionKey<ComputedRef<TournamentOwner>> =
    Symbol('tournament-owner');

export function provideTournamentOwner(
    owner: () => TournamentOwner | undefined,
) {
    const page = usePage();
    provide(
        KEY,
        computed(
            () => owner() ?? { name: page.props.auth.user.name, isMe: true },
        ),
    );
}

export function useTournamentOwner(): ComputedRef<TournamentOwner> {
    const page = usePage();
    return (
        inject(KEY, null) ??
        computed(() => ({ name: page.props.auth.user.name, isMe: true }))
    );
}
