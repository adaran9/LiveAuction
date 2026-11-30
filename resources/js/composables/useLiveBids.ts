import { router } from '@inertiajs/vue3';
import { useConnectionStatus, useEchoPublic } from '@laravel/echo-vue';
import { computed, onMounted, onUnmounted, reactive, watch } from 'vue';
import type { Auction, BidPlacedEvent, PublicBid } from '@/types';

type Source = {
    auction: Auction;
    bids: PublicBid[];
    bidCount: number;
    minNextBid: number;
    myBidderNo: number | null;
    reserveMet: boolean | null;
};

const RELOAD_ONLY = [
    'auction',
    'bids',
    'bidCount',
    'minNextBid',
    'myBidderNo',
    'ended',
    'isWinner',
    'canEdit',
    'reserveMet',
    'payment',
];

/**
 * Bid state of one auction page: starts from the server props, follows BidPlaced
 * broadcasts, and resyncs from the server after a reconnect or when the tab comes back.
 */
export function useLiveBids(props: Source) {
    const fromProps = () => ({
        currentPrice: props.auction.current_price,
        minNextBid: props.minNextBid,
        bidCount: props.bidCount,
        endsAt: props.auction.ends_at,
        reserveMet: props.reserveMet,
        bids: [...props.bids],
    });

    const live = reactive(fromProps());

    const resync = () => router.reload({ only: RELOAD_ONLY });

    // Any server reload (own bid, resync, ended) replaces the live state.
    watch(
        () => [
            props.auction,
            props.bids,
            props.bidCount,
            props.minNextBid,
            props.reserveMet,
        ],
        () => Object.assign(live, fromProps()),
    );

    // Sockets only in the browser: during server-side rendering there is no Echo connection.
    if (typeof window !== 'undefined') {
        useEchoPublic<BidPlacedEvent>(
            `auctions.${props.auction.id}`,
            '.BidPlaced',
            (event) => {
                // Events older than what the page already shows (render/subscribe gap) are ignored.
                if (
                    live.currentPrice !== null &&
                    event.amount <= live.currentPrice
                ) {
                    return;
                }

                live.currentPrice = event.amount;
                live.minNextBid = event.min_next_bid;
                live.bidCount = event.bid_count;
                live.endsAt = event.ends_at;
                live.reserveMet = event.reserve_met;
                live.bids = [
                    {
                        amount: event.amount,
                        bidder_no: event.bidder_no,
                        created_at: event.created_at,
                    },
                    ...live.bids,
                ].slice(0, 20);
            },
        );

        // The seller lowered or removed the reserve.
        useEchoPublic<{ reserve_met: boolean | null }>(
            `auctions.${props.auction.id}`,
            '.ReserveChanged',
            (event) => (live.reserveMet = event.reserve_met),
        );

        // Sold (buy now) or closed: the page fetches the final state.
        useEchoPublic(`auctions.${props.auction.id}`, '.AuctionEnded', resync);

        // Broadcasts missed while the socket was down only come back through a reload.
        const status = useConnectionStatus();
        let wasDown = false;
        watch(status, (value) => {
            if (value !== 'connected') {
                wasDown = true;
            } else if (wasDown) {
                wasDown = false;
                resync();
            }
        });

        const onVisible = () => {
            if (document.visibilityState === 'visible') {
                resync();
            }
        };
        onMounted(() =>
            document.addEventListener('visibilitychange', onVisible),
        );
        onUnmounted(() =>
            document.removeEventListener('visibilitychange', onVisible),
        );
    }

    const leaderNo = computed(() => live.bids[0]?.bidder_no ?? null);
    const iLead = computed(
        () => props.myBidderNo !== null && leaderNo.value === props.myBidderNo,
    );

    return {
        live,
        leaderNo,
        iLead,
        outbid: computed(() => props.myBidderNo !== null && !iLead.value),
    };
}
