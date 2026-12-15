---
title: Releasing a lock
nav_order: 4
---

# Releasing a lock

Four ways, in the order they usually happen.

## The page closes or is navigated away from

SPA navigation releases it at once. `wire:navigate` swaps the body without unloading the
document, so `pagehide` never fires; without hooking `livewire:navigating` a lock sat
there until it expired, minutes during which nobody else could edit a record its owner
had already walked away from. Nothing is unloading, so the release is an ordinary
Livewire request and it completes normally.

The release goes to each component on the page, not as a broadcast, so a component that
cannot take one does not stop the others getting theirs: a widget whose optional record
is simply unset no longer keeps the page's lock until it expires. A component that does
not listen for the release sends no request. The releases still go out as one pooled
Livewire request.

A component whose record is null is skipped, together with every component nested
inside it. Delete on an edit page redirects, and a release sent to that page on the way
out could not be served: the record is gone, Filament refuses to hydrate the page (a 500)
or its relation managers (a 404), and Livewire draws its error modal. Filament sets the
page's record to null after the delete; the relation managers were not part of that
request and still hold the old owner record in their snapshots, so they are found by
rendering inside the page. The lock was deleted with the record, so there was nothing to
release anyway. A create page has a null record too and holds no lock.

A real unload, meaning a closed tab or a full page load, is best effort. The request may
not survive it. That is what the timeout is for.

## The viewer stops touching the keyboard

After `heartbeat.idle_after` seconds with no keypress, pointer move or touch, the
browser stops renewing and the lock lapses on its own.

This is the rule that matters in practice. A tab beats whether or not anybody is there,
so without it a lock survived exactly as long as the tab did: open a record, go home,
and you hold it until morning.

## The timeout passes with no heartbeat at all

After `timeout` seconds the lock is ignored on sight. The next person's page picks the
record up on their next beat, and taking it clears the old row.

## Somebody takes it

Offered on the read only notification to anyone passing `unlock_gate`, and available for
any lock from the lock manager page.

## The sweep

`fllock:clear-expired` runs hourly, scheduled by the package unless `sweep_expired` is
false.

Nothing depends on it. An expired lock is already ignored, and acquiring a record clears
whatever row was there. It exists so the table and the lock manager do not fill with
rows that mean nothing, which is how "who is editing what" stops being readable. The
only rows it really collects are for records nobody ever opens again.

Deleting on read would be the alternative and is a bad trade: `isLocked()` runs on every
render, once per row wherever the indicator appears, so a fifty row page would issue
fifty deletes per render.
