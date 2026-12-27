<?php

use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

it('survives running again on SPA navigation, and listens only once', function () {
    $node = (new ExecutableFinder())->find('node');

    if ($node === null) {
        $this->markTestSkipped('Needs node to run the script.');
    }

    // wire:navigate swaps the body without unloading the document, so the script
    // runs again in the same global scope. vm.runInContext is that scope.
    preg_match('#<script>(.*?)</script>#s', file_get_contents(__DIR__.'/../../resources/views/observer.blade.php'), $matches);

    $harness = <<<'JS'
        const vm = require('node:vm')
        const listeners = []
        const target = { addEventListener: (event) => listeners.push(event) }
        const context = vm.createContext({ document: target, ...target })
        context.window = context
        const script = require('node:fs').readFileSync(0, 'utf8')
        vm.runInContext(script, context)
        vm.runInContext(script, context)
        console.log(listeners.sort().join(','))
        JS;

    $process = new Process([$node, '-e', $harness], input: $matches[1]);
    $process->mustRun();

    expect(trim($process->getOutput()))->toBe('close-modal,livewire:navigating,pagehide');
});
