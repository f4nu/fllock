<div
    x-data="{
        lastActivity: Date.now(),

        init() {
            $nextTick(() => Livewire.dispatch('fllock::init'))

            // Is anybody still there? A heartbeat from a tab left open on a
            // record its owner walked away from is not a sign of life, and
            // without this the lock outlives the working day.
            const seen = () => this.lastActivity = Date.now()

            for (const event of ['keydown', 'pointerdown', 'pointermove', 'wheel', 'touchstart']) {
                window.addEventListener(event, seen, { passive: true })
            }

            // set(..., false) is deliberate: assigning to $wire would send a
            // request of its own, and these events fire constantly. This way
            // the figure simply rides along with the next heartbeat.
            setInterval(
                () => $wire.set('idleFor', Math.round((Date.now() - this.lastActivity) / 1000), false),
                5000,
            )
        },
    }"
>
    {{-- The beat. Without `.keep-alive` Livewire pauses it while the tab is
         hidden, which is what we want: a phone suspends the page and its network
         when you switch apps, and a beat fired into that fails and greets the
         person with an error toast when they come back. --}}
    <div wire:poll{{ $keepAlive ? '.keep-alive' : '' }}{{ $onlyWhenVisible ? '.visible' : '' }}.{{ $interval }}s="beat"></div>

    <script>
        // Leaving the page inside an SPA panel. `wire:navigate` swaps the body
        // without unloading the document, so `pagehide` never fires and the
        // lock sat there until it expired -- minutes during which nobody else
        // could edit the record its owner had already walked away from.
        //
        // Nothing is unloading, so this is an ordinary Livewire request and it
        // completes normally.
        //
        // Each component gets its own release, so one that cannot take it does
        // not hold back the others. A broadcast was all or nothing: a widget
        // whose optional record was simply unset kept the page's real lock
        // until it expired. $dispatchSelf fires a non-bubbling event on the
        // component's own element, so a component that does not listen sends
        // nothing.
        //
        // Skipped: a component whose record, or owner record, has just been
        // deleted. Delete on an edit page redirects, and the release went out
        // on the way: the page and its relation managers still point at a
        // record that no longer exists, Filament refuses to hydrate them (a 500
        // for the page, a 404 for a relation manager), and Livewire drew its
        // error modal over the list the redirect landed on. Nothing is lost by
        // skipping them: the lock was deleted with the record (HasRecordLock),
        // and a modal lock cannot be open while the delete confirmation is.
        // Livewire serialises a model that no longer exists as null, which is
        // how the snapshot tells us. A create page has a null record too, and
        // holds no lock to release.
        const release = () => {
            Livewire.all().forEach((component) => {
                const data = component.snapshot?.data ?? {}

                if (data.record === null || data.ownerRecord === null) {
                    return
                }

                component.$wire.$dispatchSelf('fllock::release')
            })
        }

        document.addEventListener('livewire:navigating', release)

        // A real unload: closing the tab, or a full page load. The request may
        // not survive it, which is what the expiry is for -- this is the fast
        // path, not the guarantee.
        //
        // addEventListener, not window.onpagehide =: assigning would silently
        // replace whatever else the app has registered there.
        window.addEventListener('pagehide', release, { once: false })

        // A modal closing releases the lock its form was holding. Filament
        // dispatches this for every modal, so the page decides whether it had
        // one to release.
        window.addEventListener('close-modal', () => {
            Livewire.dispatch('fllock::release-modal')
        })
    </script>
</div>
