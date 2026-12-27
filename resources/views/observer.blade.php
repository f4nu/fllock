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
        // Once per document. `wire:navigate` keeps the document and runs this
        // script again on every page that renders the observer. Declared at the
        // top level, the second run threw on `release` already existing; without
        // that it would have added every listener a second time.
        if (! window.fllockObserving) {
            window.fllockObserving = true

            // Leaving the page inside an SPA panel. `wire:navigate` swaps the body
            // without unloading the document, so `pagehide` never fires and the
            // lock sat there until it expired -- minutes during which nobody else
            // could edit the record its owner had already walked away from.
            //
            // Nothing is unloading, so this is an ordinary Livewire request and it
            // completes normally.
            //
            // Each component gets its own release, so a component that cannot take
            // one does not stop the others getting theirs. A broadcast was all or
            // nothing: a widget whose optional record was simply unset kept the
            // page's real lock until it expired. $dispatchSelf fires a
            // non-bubbling event on the component's own element, so a component
            // that does not listen sends nothing. The releases still go out as one
            // pooled request.
            //
            // Skipped: a component whose record is null, and every component
            // nested inside it. Delete on an edit page redirects, and the release
            // went out on the way: the page and its relation managers still point
            // at a record that no longer exists, Filament refuses to hydrate them
            // (a 500 for the page, a 404 for a relation manager), and Livewire
            // drew its error modal over the list the redirect landed on. Filament
            // sets the page's record to null after the delete action, but the
            // relation managers were not part of that request, so their snapshots
            // still hold the old owner record. They render inside the page, which
            // is how we find them. Nothing is lost by skipping them: the lock was
            // deleted with the record (HasRecordLock), and a modal lock cannot be
            // open while the delete confirmation is. A create page has a null
            // record too, and holds no lock to release.
            const release = () => {
                const components = Livewire.all()
                const gone = components.filter((component) => component.snapshot?.data?.record === null)

                components.forEach((component) => {
                    if (gone.some((page) => page.el.contains(component.el))) {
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
        }
    </script>
</div>
