<?php
namespace Kahlan\Spec\Suite;

use stdClass;
use ArrayObject;
use WeakReference;
use Exception;
use ArgumentCountError;
use InvalidArgumentException;

use Kahlan\MissingImplementationException;
use Kahlan\PhpErrorException;
use Kahlan\Suite;
use Kahlan\Matcher;
use Kahlan\Reporters;
use Kahlan\Arg;
use Kahlan\Plugin\Double;

describe("Suite", function () {

    beforeEach(function () {
        $this->suite = new Suite(['matcher' => new Matcher()]);
        $this->root = $this->suite->root();
        $this->reporters = new Reporters();
    });

    context("when inspecting flow", function () {

        describe("->beforeAll()", function () {

            $this->nb = 0;

            beforeAll(function () {
                $this->nb++;
            });

            it("passes if `before` has been executed", function () use (&$nb) {

                expect($this->nb)->toBe(1);

            });

            it("passes if `before` has not been executed twice", function () use (&$nb) {

                expect($this->nb)->toBe(1);

            });

        });

        describe("->beforeEach()", function () {

            $this->nb = 0;

            beforeEach(function () {
                $this->nb++;
            });

            it("passes if `beforeEach` has been executed", function () {

                expect($this->nb)->toBe(1);

            });

            it("passes if `beforeEach` has been executed twice", function () {

                expect($this->nb)->toBe(2);

            });

            context("with sub scope", function () {

                it("passes if `beforeEach` has been executed once more", function () {

                    expect($this->nb)->toBe(3);

                });

            });

            it("passes if `beforeEach` has been executed once more", function () {

                expect($this->nb)->toBe(4);

            });

        });

        describe("->afterAll()", function () {

            $this->nb = 0;

            afterAll(function () {
                $this->nb++;
            });

            it("passes if `after` has not been executed", function () {

                expect($this->nb)->toBe(0);

            });

        });

        describe("->afterEach()", function () {

            $this->nb = 0;

            afterEach(function () {
                $this->nb++;
            });

            it("passes if `afterEach` has not been executed", function () {

                expect($this->nb)->toBe(0);

            });

            it("passes if `afterEach` has been executed", function () {

                expect($this->nb)->toBe(1);

            });

            context("with sub scope", function () {

                it("passes if `afterEach` has been executed once more", function () {

                    expect($this->nb)->toBe(2);

                });

            });

            it("passes if `afterEach` has been executed once more", function () {

                expect($this->nb)->toBe(3);

            });

        });

        it("runs nested `afterEach()` in the correct order", function () {

            $order = [];

            $describe = $this->root->describe("", function () use (&$order) {

                $this->afterEach(function () use (&$order) {
                    $order[] = 'level1';
                });

                $this->describe("describe", function () use (&$order) {

                    $this->afterEach(function () use (&$order) {
                        $order[] = 'level2a';
                    });

                    $this->afterEach(function () use (&$order) {
                        $order[] = 'level2b';
                    });

                    $this->it("it1", function () {
                        expect(true)->toBe(true);
                    });

                    $this->it("it2", function () {
                        expect(true)->toBe(true);
                    });

                });

            });

            $this->suite->run();

            expect($order)->toBe(['level2b', 'level2a', 'level1', 'level2b', 'level2a', 'level1']);

        });

        it("runs nested `afterAll()` in the correct order", function () {

            $order = [];

            $describe = $this->root->describe("", function () use (&$order) {

                $this->afterAll(function () use (&$order) {
                    $order[] = 'level1';
                });

                $this->describe("describe", function () use (&$order) {

                    $this->afterAll(function () use (&$order) {
                        $order[] = 'level2a';
                    });

                    $this->afterAll(function () use (&$order) {
                        $order[] = 'level2b';
                    });

                    $this->it("it1", function () {
                        expect(true)->toBe(true);
                    });

                    $this->it("it2", function () {
                        expect(true)->toBe(true);
                    });

                });

            });

            $this->suite->run();

            expect($order)->toBe(['level2b', 'level2a', 'level1']);

        });

        it("runs static closures", function () {

            $order = [];

            $this->root->describe("static describe", static function () use (&$order) {
                $order[] = 'describe';
            });

            $this->root->describe("describe", function () use (&$order) {

                $this->beforeAll(static function () use (&$order) {
                    $order[] = 'beforeAll';
                });

                $this->beforeEach(static function () use (&$order) {
                    $order[] = 'beforeEach';
                });

                $this->afterEach(static function () use (&$order) {
                    $order[] = 'afterEach';
                });

                $this->afterAll(static function () use (&$order) {
                    $order[] = 'afterAll';
                });

                $this->it("it", static function () use (&$order) {
                    $order[] = 'it';
                    expect(true)->toBe(true);
                });

            });

            $this->suite->run();

            expect($order)->toBe(['describe', 'beforeAll', 'beforeEach', 'it', 'afterEach', 'afterAll']);
            expect($this->suite->status())->toBe(0);

        });

        it("reports errors occuring in describes", function () {

            $describe = $this->root->describe("", function () {
                $undefined++;
            });

            $this->suite->run();

            $results = $this->suite->summary()->logs('errored');
            expect($results)->toHaveLength(1);

            $report = reset($results);

            if (PHP_MAJOR_VERSION < 8) {
                expect($report->exception()->getMessage())->toBe("`E_NOTICE` Undefined variable: undefined");
            } else {
                expect($report->exception()->getMessage())->toBe("`E_WARNING` Undefined variable \$undefined");
            }

            expect($report->type())->toBe('errored');
            expect($report->messages())->toBe(['', '']);

            expect($this->suite->status())->toBe(1);

        });

    });

    describe("->describe()", function () {

        it("creates a sub suite of specs inside the root suite", function () {

            $describe = $this->root->describe("->method()", function () {});

            expect($describe->message())->toBe('->method()');
            expect($describe->parent())->toBe($this->root);

            $blocks = $this->root->children();
            expect($describe)->toBe(end($blocks));

        });

    });

    describe("->context()", function () {

        it("creates a contextualized suite of specs inside the root suite", function () {

            $context = $this->root->context("->method()", function () {});

            expect($context->message())->toBe('->method()');
            expect($context->parent())->toBe($this->root);

            $blocks = $this->root->children();
            expect($context)->toBe(end($blocks));

        });

    });

    describe("->it()", function () {

        it("creates a spec", function () {

            $this->root->it("does some things", function () {});

            $specs = $this->root->children();
            $it = end($specs);

            expect($it->message())->toBe('it does some things');
            expect($it->parent())->toBe($this->root);

        });

    });

    describe("->beforeAll()", function () {

        it("creates a before callback", function () {

            $callbacks = $this->root->callbacks('beforeAll');
            expect($callbacks)->toHaveLength(0);

            $this->root->beforeAll(function () {});
            $callbacks = $this->root->callbacks('beforeAll');
            expect($callbacks)->toHaveLength(1);

        });

        it("captures errors", function () {

            $describe = $this->root->describe("", function () {

                $this->beforeAll(function () {
                    $undefined++;
                });

                $this->it("it", function () {
                    $this->expect(true)->toBe(true);
                });

            });

            $this->suite->run(['reporters' => $this->reporters]);

            $summary = $this->suite->summary();

            expect($summary->passed())->toBe(0);
            expect($summary->errored())->toBe(1);

            $errors = $summary->logs('errored');

            expect($errors)->toHaveLength(1);
            $log = reset($errors);

            if (PHP_MAJOR_VERSION < 8) {
                expect($log->exception()->getMessage())->toBe("`E_NOTICE` Undefined variable: undefined");
            } else {
                expect($log->exception()->getMessage())->toBe("`E_WARNING` Undefined variable \$undefined");
            }

            expect($this->suite->total())->toBe(1);

            expect($this->suite->active())->toBe(1);
            expect($this->root->focused())->toBe(false);
            expect($this->suite->status())->toBe(1);

        });

        it("autoclears plugins", function () {

            $describe = $this->root->describe("", function () {

                $double = Double::instance();

                $this->describe("first", function () use ($double) {

                    $this->beforeAll(function () use ($double) {
                        allow($double)->toReceive('hello')->andReturn('world');
                    });

                });

                $this->describe("second", function () use ($double) {

                    $this->it("it", function () use ($double) {
                        $this->expect($double->hello())->not->toBe('world');
                    });

                });

            });

            $this->suite->run([
                'reporters' => $this->reporters,
                'autoclear' => [
                    'Kahlan\Plugin\Monkey',
                    'Kahlan\Plugin\Stub',
                    'Kahlan\Plugin\Quit',
                    'Kahlan\Plugin\Call\Calls'
                ]
            ]);
            $summary = $this->suite->summary();

            expect($summary->passed())->toBe(1);

        });

    });

    describe("->afterAll()", function () {

        it("creates a before callback", function () {

            $callbacks = $this->root->callbacks('afterAll');
            expect($callbacks)->toHaveLength(0);

            $this->root->afterAll(function () {});
            $callbacks = $this->root->callbacks('afterAll');
            expect($callbacks)->toHaveLength(1);

        });

        it("captures errors", function () {

            $describe = $this->root->describe("", function () {

                $this->afterAll(function () {
                    $undefined++;
                });

                $this->it("it", function () {
                    $this->expect(true)->toBe(true);
                });

            });

            $this->suite->run(['reporters' => $this->reporters]);

            $summary = $this->suite->summary();

            expect($summary->passed())->toBe(1);
            expect($summary->errored())->toBe(1);

            $errors = $summary->logs('errored');

            expect($errors)->toHaveLength(1);
            $log = reset($errors);

            if (PHP_MAJOR_VERSION < 8) {
                expect($log->exception()->getMessage())->toBe("`E_NOTICE` Undefined variable: undefined");
            } else {
                expect($log->exception()->getMessage())->toBe("`E_WARNING` Undefined variable \$undefined");
            }
            expect($this->suite->total())->toBe(1);

            expect($this->suite->active())->toBe(1);
            expect($this->root->focused())->toBe(false);
            expect($this->suite->status())->toBe(1);

        });

    });

    describe("->beforeEach()", function () {

        it("creates a beforeEach callback", function () {

            $callbacks = $this->root->callbacks('beforeEach');
            expect($callbacks)->toHaveLength(0);

            $this->root->beforeEach(function () {});
            $callbacks = $this->root->callbacks('beforeEach');
            expect($callbacks)->toHaveLength(1);

        });

    });

    describe("->afterEach()", function () {

        it("creates a before callback", function () {

            $callbacks = $this->root->callbacks('afterEach');
            expect($callbacks)->toHaveLength(0);

            $this->root->afterEach(function () {});
            $callbacks = $this->root->callbacks('afterEach');
            expect($callbacks)->toHaveLength(1);

        });

    });

    describe("->total()/->active()", function () {

        it("return the total/enabled number of specs", function () {

            $describe = $this->root->describe("", function () {

                $this->exectuted = ['it' => 0, 'fit' => 0];

                $this->describe("fdescribe", function () {

                    $this->it("it", function () {
                        $this->exectuted['it']++;
                    });

                    $this->describe("describe", function () {

                        $this->fit("fit", function () {
                            $this->exectuted['fit']++;
                        });

                        $this->it("it", function () {
                            $this->exectuted['it']++;
                        });

                    });

                });

            });

            expect($this->suite->total())->toBe(3);
            expect($this->suite->active())->toBe(1);

        });

    });

    describe("->fdescribe()", function () {

        it("executes only the `it` in focused mode", function () {

            $exectuted = new ArrayObject(['it' => 0, 'fit' => 0]);

            $describe = $this->root->describe("", function () use ($exectuted) {

                $this->exectuted = $exectuted;

                $this->describe("->describe()", function () {

                    $this->it("it", function () {
                        $this->exectuted['it']++;
                    });

                });

                $this->fdescribe("->fdescribe()", function () {

                    $this->fit("fit", function () {
                        $this->exectuted['fit']++;
                    });

                    $this->it("it", function () {
                        $this->exectuted['it']++;
                    });

                });

            });

            $this->suite->run(['reporters' => $this->reporters]);

            expect($exectuted->getArrayCopy())->toEqual(['it' => 0, 'fit' => 1]);
            expect($this->root->focused())->toBe(true);
            expect($this->suite->total())->toBe(3);
            expect($this->suite->active())->toBe(1);
            expect($this->suite->status())->toBe(1);

        });

        it("executes all `it` in focused mode if no one is focused", function () {

            $exectuted = new ArrayObject(['it' => 0, 'fit' => 0]);

            $describe = $this->root->describe("", function () use ($exectuted) {

                $this->exectuted = $exectuted;

                $this->fdescribe("->fdescribe()", function () {

                    $this->it("assumes fit due to the parent", function () {
                        $this->exectuted['fit']++;
                    });

                    $this->it("assumes fit due to the parent", function () {
                        $this->exectuted['fit']++;
                    });

                });

            });

            $this->suite->run(['reporters' => $this->reporters]);

            expect($exectuted->getArrayCopy())->toEqual(['it' => 0, 'fit' => 2]);
            expect($this->root->focused())->toBe(true);
            expect($this->suite->total())->toBe(2);
            expect($this->suite->active())->toBe(2);
            expect($this->suite->status())->toBe(1);

        });

        it("executes all `it` in focused mode if no one is focused in a nested way", function () {

            $exectuted = new ArrayObject(['it' => 0, 'fit' => 0]);

            $describe = $this->root->describe("", function () use ($exectuted) {

                $this->exectuted = $exectuted;

                $this->fdescribe("->fdescribe()", function () {

                    $this->it("assumes fit due to the parent", function () {
                        $this->exectuted['fit']++;
                    });

                    $this->it("assumes fit due to the parent", function () {
                        $this->exectuted['fit']++;
                    });

                    $this->describe("->describe()", function () {

                        $this->it("assumes fit due to the parent", function () {
                            $this->exectuted['fit']++;
                        });

                        $this->it("assumes fit due to the parent", function () {
                            $this->exectuted['fit']++;
                        });

                    });

                });

            });

            $this->suite->run(['reporters' => $this->reporters]);

            expect($exectuted->getArrayCopy())->toEqual(['it' => 0, 'fit' => 4]);
            expect($this->root->focused())->toBe(true);
            expect($this->suite->total())->toBe(4);
            expect($this->suite->active())->toBe(4);
            expect($this->suite->status())->toBe(1);

        });

    });

    describe("->fcontext()", function () {

        it("executes only the `it` in focused mode", function () {

            $exectuted = new ArrayObject(['it' => 0, 'fit' => 0]);

            $context = $this->root->context("", function () use ($exectuted) {

                $this->exectuted = $exectuted;

                $this->fcontext("->fcontext()", function () {

                    $this->fit("assumes fit due to the parent", function () {
                        $this->exectuted['fit']++;
                    });

                    $this->it("assumes fit due to the parent", function () {
                        $this->exectuted['it']++;
                    });

                });

            });

            $this->suite->run(['reporters' => $this->reporters]);

            expect($exectuted->getArrayCopy())->toEqual(['it' => 0, 'fit' => 1]);
            expect($this->root->focused())->toBe(true);
            expect($this->suite->total())->toBe(2);
            expect($this->suite->active())->toBe(1);
            expect($this->suite->status())->toBe(1);

        });

        it("executes all `it` in focused mode if no one is focused", function () {

            $exectuted = new ArrayObject(['it' => 0, 'fit' => 0]);

            $context = $this->root->context("", function () use ($exectuted) {

                $this->exectuted = $exectuted;

                $this->fcontext("->fcontext()", function () {

                    $this->it("assumes fit due to the parent", function () {
                        $this->exectuted['fit']++;
                    });

                    $this->it("assumes fit due to the parent", function () {
                        $this->exectuted['fit']++;
                    });

                });

            });

            $this->suite->run(['reporters' => $this->reporters]);

            expect($exectuted->getArrayCopy())->toEqual(['it' => 0, 'fit' => 2]);
            expect($this->root->focused())->toBe(true);
            expect($this->suite->total())->toBe(2);
            expect($this->suite->active())->toBe(2);
            expect($this->suite->status())->toBe(1);

        });

        it("executes all `it` in focused mode if no one is focused in a nested way", function () {

            $exectuted = new ArrayObject(['it' => 0, 'fit' => 0]);

            $context = $this->root->context("", function () use ($exectuted) {

                $this->exectuted = $exectuted;

                $this->fcontext("->fcontext()", function () {

                    $this->it("assumes fit due to the parent", function () {
                        $this->exectuted['fit']++;
                    });

                    $this->it("assumes fit due to the parent", function () {
                        $this->exectuted['fit']++;
                    });

                    $this->context("->context()", function () {

                        $this->it("assumes fit due to the parent", function () {
                            $this->exectuted['fit']++;
                        });

                        $this->it("assumes fit due to the parent", function () {
                            $this->exectuted['fit']++;
                        });

                    });

                });

            });

            $this->suite->run(['reporters' => $this->reporters]);

            expect($exectuted->getArrayCopy())->toEqual(['it' => 0, 'fit' => 4]);
            expect($this->root->focused())->toBe(true);
            expect($this->suite->total())->toBe(4);
            expect($this->suite->active())->toBe(4);
            expect($this->suite->status())->toBe(1);

        });

    });

    describe("->fit()", function () {

        it("executes only the focused `it`", function () {

            $exectuted = new ArrayObject(['it' => 0, 'fit' => 0]);

            $describe = $this->root->describe("", function () use ($exectuted) {

                $this->exectuted = $exectuted;

                $this->it("an it", function () {
                    $this->exectuted['it']++;
                });

                $this->fit("an fit", function () {
                    $this->exectuted['fit']++;
                });

                $this->it("an it", function () {
                    $this->exectuted['it']++;
                });

                $this->fit("an fit", function () {
                    $this->exectuted['fit']++;
                });

            });

            $this->suite->run(['reporters' => $this->reporters]);

            expect($exectuted->getArrayCopy())->toEqual(['it' => 0, 'fit' => 2]);
            expect($this->root->focused())->toBe(true);
            expect($this->suite->total())->toBe(4);
            expect($this->suite->active())->toBe(2);
            expect($this->suite->status())->toBe(1);

        });

        it("propagates the exclusivity up to parents", function () {

            $exectuted = new ArrayObject(['it' => 0, 'fit' => 0]);

            $describe = $this->root->describe("", function () use ($exectuted) {

                $this->exectuted = $exectuted;

                $this->fdescribe("fdescribe", function () {

                    $this->describe("describe", function () {

                        $this->it("it", function () {
                            $this->exectuted['it']++;
                        });

                        $this->fit("fit", function () {
                            $this->exectuted['fit']++;
                        });

                    });

                });

            });

            $this->suite->run(['reporters' => $this->reporters]);

            expect($exectuted->getArrayCopy())->toEqual(['it' => 0, 'fit' => 1]);
            expect($this->root->focused())->toBe(true);
            expect($this->suite->total())->toBe(2);
            expect($this->suite->active())->toBe(1);
            expect($this->suite->status())->toBe(1);

        });

        it("propagates the exclusivity up to parents bis", function () {

            $exectuted = new ArrayObject(['it' => 0, 'fit' => 0]);

            $describe = $this->root->describe("", function () use ($exectuted) {

                $this->exectuted = $exectuted;

                $this->describe("fdescribe", function () {

                    $this->it("it", function () {
                        $this->exectuted['it']++;
                    });

                    $this->describe("describe", function () {

                        $this->fit("fit", function () {
                            $this->exectuted['fit']++;
                        });

                        $this->it("it", function () {
                            $this->exectuted['it']++;
                        });

                    });

                });

            });

            $this->suite->run(['reporters' => $this->reporters]);

            expect($exectuted->getArrayCopy())->toEqual(['it' => 0, 'fit' => 1]);
            expect($this->root->focused())->toBe(true);
            expect($this->suite->total())->toBe(3);
            expect($this->suite->active())->toBe(1);
            expect($this->suite->status())->toBe(1);

        });

    });

    describe("->focused()", function () {

        it("returns the references of runned focused specs", function () {

            $describe = $this->root->describe("focused suite", function () {

                $this->exectuted = ['it' => 0, 'fit' => 0];

                $this->it("an it", function () {
                    $this->exectuted['it']++;
                });

                $this->fit("an fit", function () {
                    $this->exectuted['fit']++;
                });

                $this->it("another it", function () {
                    $this->exectuted['it']++;
                });

                $this->fit("another fit", function () {
                    $this->exectuted['fit']++;
                });

            });

            $this->suite->run();

            expect($this->suite->summary()->get('focused'))->toHaveLength(2);

        });

    });

    describe("->xdecribe()", function () {

        it("propagates the exclusion down to children", function () {

            $exectuted = new ArrayObject([
                'beforeAll' => 0,
                'afterAll' => 0,
                'beforeEach' => 0,
                'afterEach' => 0,
                'it' => 0
            ]);

            $describe = $this->root->describe("", function () use ($exectuted) {

                $this->exectuted = $exectuted;

                $this->beforeAll(function () {
                    $this->exectuted['beforeAll']++;
                });

                $this->afterAll(function () {
                    $this->exectuted['afterAll']++;
                });

                $this->beforeEach(function () {
                    $this->exectuted['beforeEach']++;
                });

                $this->afterEach(function () {
                    $this->exectuted['afterEach']++;
                });

                $this->it("it1", function () {
                    $this->exectuted['it']++;
                });

                $this->xdescribe("xdescribe", function () {

                    $this->beforeAll(function () {
                        $this->exectuted['beforeAll']++;
                    });

                    $this->afterAll(function () {
                        $this->exectuted['afterAll']++;
                    });

                    $this->beforeEach(function () {
                        $this->exectuted['beforeEach']++;
                    });

                    $this->afterEach(function () {
                        $this->exectuted['afterEach']++;
                    });

                    $this->it("it2", function () {
                        $this->exectuted['it']++;
                    });

                    $this->it("it3", function () {
                        $this->exectuted['it']++;
                    });

                });

            });

            $this->suite->run();

            expect($exectuted->getArrayCopy())->toEqual([
                'beforeAll' => 1,
                'afterAll' => 1,
                'beforeEach' => 1,
                'afterEach' => 1,
                'it' => 1
            ]);
            expect($this->suite->total())->toBe(3);
            expect($this->suite->active())->toBe(1);
            expect($this->suite->status())->toBe(0);

        });

    });

    describe("->xcontext()", function () {

        it("propagates the exclusion down to children", function () {

            $exectuted = new ArrayObject([
                'beforeAll' => 0,
                'afterAll' => 0,
                'beforeEach' => 0,
                'afterEach' => 0,
                'it' => 0
            ]);

            $describe = $this->root->describe("", function () use ($exectuted) {

                $this->exectuted = $exectuted;

                $this->beforeAll(function () {
                    $this->exectuted['beforeAll']++;
                });

                $this->afterAll(function () {
                    $this->exectuted['afterAll']++;
                });

                $this->beforeEach(function () {
                    $this->exectuted['beforeEach']++;
                });

                $this->afterEach(function () {
                    $this->exectuted['afterEach']++;
                });

                $this->it("it1", function () {
                    $this->exectuted['it']++;
                });

                $this->xcontext("xcontext", function () {

                    $this->beforeAll(function () {
                        $this->exectuted['beforeAll']++;
                    });

                    $this->afterAll(function () {
                        $this->exectuted['afterAll']++;
                    });

                    $this->beforeEach(function () {
                        $this->exectuted['beforeEach']++;
                    });

                    $this->afterEach(function () {
                        $this->exectuted['afterEach']++;
                    });

                    $this->it("it2", function () {
                        $this->exectuted['it']++;
                    });

                    $this->it("it3", function () {
                        $this->exectuted['it']++;
                    });

                });

            });

            $this->suite->run();

            expect($exectuted->getArrayCopy())->toEqual([
                'beforeAll' => 1,
                'afterAll' => 1,
                'beforeEach' => 1,
                'afterEach' => 1,
                'it' => 1
            ]);
            expect($this->suite->total())->toBe(3);
            expect($this->suite->active())->toBe(1);
            expect($this->suite->status())->toBe(0);

        });

    });

    describe("->xit()", function () {

        it("skips excluded `it`", function () {

            $exectuted = new ArrayObject(['it' => 0]);

            $describe = $this->root->describe("", function () use ($exectuted) {

                $this->exectuted = $exectuted;

                $this->it("an it", function () {
                    $this->exectuted['it']++;
                });

                $this->xit("an xit", function () {
                    $this->exectuted['it']++;
                });

                $this->it("another it", function () {
                    $this->exectuted['it']++;
                });

            });

            $this->suite->run();

            expect($exectuted->getArrayCopy())->toEqual(['it' => 2]);
            expect($this->suite->total())->toBe(3);
            expect($this->suite->active())->toBe(2);
            expect($describe->children()[1]->excluded())->toBe(true);
            expect($this->suite->status())->toBe(0);

        });

        it("skips excluded `it` in focus mode", function () {

            $exectuted = new ArrayObject(['it' => 0]);

            $describe = $this->root->describe("", function () use ($exectuted) {

                $this->exectuted = $exectuted;

                $this->it("an it", function () {
                    $this->exectuted['it']++;
                });

                $this->xit("an xit", function () {
                    $this->exectuted['it']++;
                });

                $this->it("another it", function () {
                    $this->exectuted['it']++;
                });

            }, null, 'focus');

            $this->suite->run();

            expect($exectuted->getArrayCopy())->toEqual(['it' => 2]);
            expect($this->suite->total())->toBe(3);
            expect($this->suite->active())->toBe(2);
            expect($describe->children()[1]->excluded())->toBe(true);
            expect($this->suite->status())->toBe(1);

        });

    });

    describe("skipIf", function () {

        it("skips specs in a before", function () {

            $exectuted = new ArrayObject(['it' => 0]);

            $describe = $this->root->describe("skip suite", function () use ($exectuted) {

                $this->exectuted = $exectuted;

                beforeAll(function () {
                    skipIf(true);
                });

                $this->it("an it", function () {
                    $this->exectuted['it']++;
                });

                $this->it("another it", function () {
                    $this->exectuted['it']++;
                });

            });

            $reporters = Double::instance();

            expect($reporters)->toReceive('dispatch')->with('start', ['total' => 2])->ordered;
            expect($reporters)->toReceive('dispatch')->with('suiteStart', $describe)->ordered;
            expect($reporters)->toReceive('dispatch')->with('specStart', Arg::toBeAnInstanceOf('Kahlan\Block\Specification'))->ordered;
            expect($reporters)->toReceive('dispatch')->with('specEnd', Arg::toBeAnInstanceOf('Kahlan\Log'))->ordered;
            expect($reporters)->toReceive('dispatch')->with('specStart', Arg::toBeAnInstanceOf('Kahlan\Block\Specification'))->ordered;
            expect($reporters)->toReceive('dispatch')->with('specEnd', Arg::toBeAnInstanceOf('Kahlan\Log'))->ordered;
            expect($reporters)->toReceive('dispatch')->with('suiteEnd', $describe)->ordered;
            expect($reporters)->toReceive('dispatch')->with('end', Arg::toBeAnInstanceOf('Kahlan\Summary'))->ordered;

            $this->suite->run(['reporters' => $reporters]);

            expect($exectuted->getArrayCopy())->toEqual(['it' => 0]);
            expect($this->root->focused())->toBe(false);
            expect($this->suite->status())->toBe(0);

        });

        it("skips specs in a beforeEach", function () {

            $exectuted = new ArrayObject(['it' => 0]);

            $describe = $this->root->describe("skip suite", function () use ($exectuted) {

                $this->exectuted = $exectuted;

                beforeEach(function () {
                    skipIf(true);
                });

                $this->it("an it", function () {
                    $this->exectuted['it']++;
                });

                $this->it("another it", function () {
                    $this->exectuted['it']++;
                });

            });

            $reporters = Double::instance();

            expect($reporters)->toReceive('dispatch')->with('start', ['total' => 2])->ordered;
            expect($reporters)->toReceive('dispatch')->with('suiteStart', $describe)->ordered;
            expect($reporters)->toReceive('dispatch')->with('specStart', Arg::toBeAnInstanceOf('Kahlan\Block\Specification'))->ordered;
            expect($reporters)->toReceive('dispatch')->with('specEnd', Arg::toBeAnInstanceOf('Kahlan\Log'))->ordered;
            expect($reporters)->toReceive('dispatch')->with('specStart', Arg::toBeAnInstanceOf('Kahlan\Block\Specification'))->ordered;
            expect($reporters)->toReceive('dispatch')->with('suiteEnd', $describe)->ordered;
            expect($reporters)->toReceive('dispatch')->with('end', Arg::toBeAnInstanceOf('Kahlan\Summary'))->ordered;

            $this->suite->run(['reporters' => $reporters]);

            expect($exectuted->getArrayCopy())->toEqual(['it' => 0]);
            expect($this->root->focused())->toBe(false);
            expect($this->suite->status())->toBe(0);

        });

    });

    describe("::hash()", function () {

        it("creates an hash from objects", function () {

            $instance = new stdClass();

            $hash1 = Suite::hash($instance);
            $hash2 = Suite::hash($instance);
            $hash3 = Suite::hash(new stdClass());

            expect($hash1)->toBe($hash2);
            expect($hash1)->not->toBe($hash3);

        });

        it("creates an hash from class names", function () {

            $class = 'hello\world\class';
            $hash = Suite::hash($class);
            expect($hash)->toBe($class);

        });

        it("Throws an exception if values are not string or objects", function () {

            $closure = function () {
                $hash = Suite::hash([]);
            };

            expect($closure)->toThrow(new InvalidArgumentException("Error, the passed argument is not hashable."));

        });

    });

    describe("::register()", function () {

        it("registers an hash", function () {

            $instance = new stdClass();

            $hash = Suite::hash($instance);
            Suite::register($hash);

            expect(Suite::registered($hash))->toBe(true);

        });

    });

    describe("::register()", function () {

        it("return `false` if the hash is not registered", function () {

            $instance = new stdClass();

            $hash = Suite::hash($instance);

            expect(Suite::registered($hash))->toBe(false);

        });

    });

    describe("::reset()", function () {

        it("clears registered hashes", function () {

            $instance = new stdClass();

            $hash = Suite::hash($instance);
            Suite::register($hash);

            expect(Suite::registered($hash))->toBe(true);

            Suite::reset();

            expect(Suite::registered($hash))->toBe(false);

        });

    });

    describe("->status()", function () {

        it("returns `0` if a specs suite passes", function () {

            $describe = $this->root->describe("", function () {
                $this->it("passes", function () {
                    $this->expect(true)->toBe(true);
                });
            });

            $this->suite->run();
            expect($this->suite->status())->toBe(0);

        });

        it("returns `1` if a specs suite fails", function () {

            $describe = $this->root->describe("", function () {
                $this->it("fails", function () {
                    $this->expect(true)->toBe(false);
                });
            });

            $this->suite->run();
            expect($this->suite->status())->toBe(1);

        });

        it("forces a specified return status", function () {

            $describe = $this->root->describe("", function () {
                $this->it("passes", function () {
                    $this->expect(true)->toBe(true);
                });
            });

            $this->suite->run();
            expect($this->suite->status())->toBe(0);

            $this->suite->status(1);
            expect($this->suite->status())->toBe(1);

        });

    });

    describe("->run()", function () {

        it("run the suite", function () {

            $describe = $this->root->describe("", function () {

                $this->it("runs a spec", function () {
                    $this->expect(true)->toBe(true);
                });

            });

            $this->suite->run();
            expect($this->suite->status())->toBe(0);

        });

        it("releases values passed to `expect()` once a spec has ended", function () {

            $ref = null;

            $this->root->describe("", function () use (&$ref) {

                $this->it("expects an object", function () use (&$ref) {
                    $object = new stdClass();
                    $ref = WeakReference::create($object);
                    $this->expect($object)->toBe($object);
                });

            });

            $this->suite->run();
            gc_collect_cycles();

            expect($this->suite->status())->toBe(0);
            expect($ref->get())->toBe(null);

        });

        it("releases group scope values once a group has ended", function () {

            $ref = null;

            $this->root->describe("", function () use (&$ref) {

                $this->beforeAll(function () use (&$ref) {
                    $this->object = new stdClass();
                    $ref = WeakReference::create($this->object);
                });

                $this->it("reads the group scope", function () {
                    $this->expect(isset($this->object))->toBe(true);
                });

            });

            $this->suite->run();
            gc_collect_cycles();

            expect($this->suite->status())->toBe(0);
            expect($ref->get())->toBe(null);

        });

        it("releases scope values of groups which did not run", function () {

            $refs = new ArrayObject();
            $track = function ($name) use ($refs) {
                $object = new stdClass();
                $refs[$name] = WeakReference::create($object);
                return $object;
            };

            $this->root->describe("excluded", function () use ($track) {
                $this->object = $track('excluded');
                $this->describe("nested", function () use ($track) {
                    $this->object = $track('excluded nested');
                    $this->it("does nothing", function () {
                    });
                });
            }, null, 'exclude');

            $this->root->describe("not focused", function () use ($track) {
                $this->object = $track('not focused');
                $this->it("does nothing", function () {
                });
            });

            $this->root->describe("focused", function () {
                $this->it("runs", function () {
                    $this->expect(true)->toBe(true);
                });
            }, null, 'focus');

            $this->suite->run();
            gc_collect_cycles();

            $alive = array_keys(array_filter($refs->getArrayCopy(), function ($ref) {
                return $ref->get() !== null;
            }));
            expect($alive)->toBe([]);

        });

        it("releases scope values of groups disabled by partitioning", function () {

            $ref = null;

            $this->root->describe("first", function () use (&$ref) {
                $this->object = new stdClass();
                $ref = WeakReference::create($this->object);
                $this->it("does nothing", function () {
                });
            });

            $this->root->describe("second", function () {
                $this->it("does nothing", function () {
                });
                $this->it("does nothing either", function () {
                });
            });

            $this->suite->run(['part' => '2/2']);
            gc_collect_cycles();

            expect($this->root->children()[0]->enabled())->toBe(false);
            expect($ref->get())->toBe(null);

        });

        it("releases values passed to `expect()` in a spec returning its expectation", function () {

            $refs = new ArrayObject();
            $track = function () use ($refs) {
                $object = new stdClass();
                $refs[] = WeakReference::create($object);
                return $object;
            };

            $this->root->describe("", function () use ($track) {

                $this->it("expects an object", fn() => $this->expect($track())->toBeAnInstanceOf(stdClass::class));

            });

            $this->suite->run();
            gc_collect_cycles();

            expect($this->suite->status())->toBe(0);
            expect($refs)->toHaveLength(1);
            expect($refs[0]->get())->toBe(null);

        });

        it("keeps failed expectation data for the end of run report", function () {

            $this->root->describe("", function () {

                $this->it("fails", function () {
                    $this->expect(1)->toBe(2);
                });

            });

            $this->suite->run();

            $results = $this->suite->summary()->logs('failed');
            expect($results)->toHaveLength(1);

            $report = reset($results);
            expect($report->children()[0]->data())->toBe([
                'actual'   => 1,
                'expected' => 2
            ]);

        });

        it("calls `afterEach` callbacks if an exception occurs during callbacks", function () {

            $inAfterEach = new ArrayObject(['count' => 0]);

            $describe = $this->root->describe("", function () use ($inAfterEach) {

                $this->inAfterEach = $inAfterEach;

                $this->beforeEach(function () {
                    throw new Exception('Breaking the flow should execute afterEach anyway.');
                });

                $this->it("does nothing", function () {
                });

                $this->afterEach(function () {
                    $this->inAfterEach['count']++;
                });

            });

            $this->suite->run();

            expect($inAfterEach['count'])->toBe(1);

            $results = $this->suite->summary()->logs('errored');
            expect($results)->toHaveLength(1);

            $report = reset($results);
            $actual = $report->exception()->getMessage();
            expect($actual)->toBe('Breaking the flow should execute afterEach anyway.');

            expect($this->suite->status())->toBe(1);

        });

        it("logs error if an exception is occuring during an `afterEach` callbacks", function () {

            $describe = $this->root->describe("", function () {

                $this->it("does nothing", function () {
                });

                $this->afterEach(function () {
                    throw new Exception('Errors occured in afterEach should be logged anyway.');
                });

            });

            $this->suite->run();

            $results = $this->suite->summary()->logs('errored');

            expect($results)->toHaveLength(1);

            $report = reset($results);
            $actual = $report->exception()->getMessage();
            expect($actual)->toBe('Errors occured in afterEach should be logged anyway.');

            expect($this->suite->status())->toBe(1);

        });

        it("logs `MissingImplementationException` when thrown", function () {

            $missing = new MissingImplementationException();

            $describe = $this->root->describe("", function () use ($missing) {

                $this->it("throws an `MissingImplementationException`", function () use ($missing) {
                    throw $missing;
                });

            });

            $this->suite->run();

            $results = $this->suite->summary()->logs('errored');
            expect($results)->toHaveLength(1);

            $report = reset($results);
            expect($report->exception())->toBe($missing);
            expect($report->type())->toBe('errored');
            expect($report->messages())->toBe(['', '', 'it throws an `MissingImplementationException`']);

            expect($this->suite->status())->toBe(1);
        });

        it("fails fast", function () {

            $describe = $this->root->describe("", function () {

                $this->it("fails1", function () {
                    $this->expect(true)->toBe(false);
                });

                $this->it("fails2", function () {
                    $this->expect(true)->toBe(false);
                });

                $this->it("fails3", function () {
                    $this->expect(true)->toBe(false);
                });

            });

            $this->suite->run(['ff' => 1]);

            $failed = $this->suite->summary()->logs('failed');

            expect($failed)->toHaveLength(1);
            expect($this->root->focused())->toBe(false);
            expect($this->suite->status())->toBe(1);

        });

        it("fails after two failures", function () {

            $describe = $this->root->describe("", function () {

                $this->it("fails1", function () {
                    $this->expect(true)->toBe(false);
                });

                $this->it("fails2", function () {
                    $this->expect(true)->toBe(false);
                });

                $this->it("fails3", function () {
                    $this->expect(true)->toBe(false);
                });

            });

            $this->suite->run(['ff' => 2]);

            $failed = $this->suite->summary()->logs('failed');

            expect($failed)->toHaveLength(2);
            expect($this->root->focused())->toBe(false);
            expect($this->suite->status())->toBe(1);

        });

        it("attaches the current context to functions declared in a scope when executed", function () {

            $describe = $this->root->describe("", function () {

                $this->beforeEach(function () {
                    $this->testFunction = function () {
                        return $this->value;
                    };
                });

                $this->describe("first", function () {
                    $this->beforeEach(function () {
                        $this->value = 'value1';
                    });

                    $this->it("works", function () {
                        expect($this->testFunction())->toEqual('value1');
                    });
                });

                $this->describe("second", function () {
                    $this->beforeEach(function () {
                        $this->value = 'value2';
                    });

                    $this->it("works", function () {
                        expect($this->testFunction())->toEqual('value2');
                    });
                });

            });

            $this->suite->run();
            expect($this->suite->status())->toBe(0);

        });

        it("doesn't attempt to rebind a callable no declared in a kahlan scope", function () {

            $describe = $this->root->describe("", function () {

                $this->describe("first", function () {
                    $this->beforeEach(function () {
                        $this->callableObject = new class {
                            public $calledMethod = null;
                            public function __invoke()
                            {}
                            public function __call($method, $params = [])
                            {
                                $this->calledMethod = $method;
                            }
                        };
                    });

                    $this->it("works", function () {
                        $this->callableObject();
                        expect($this->callableObject->calledMethod)->toBe(null);
                    });
                });

            });

            $this->suite->run();
            expect($this->suite->status())->toBe(0);

        });

    });

    describe("->_errorHandler()", function () {

        it("converts E_NOTICE error to an exception", function () {

            $closure = function () {
                $a = $b;
            };
            if (PHP_MAJOR_VERSION < 8) {
                expect($closure)->toThrow(new PhpErrorException("`E_NOTICE` Undefined variable: b"));
            } else {
                expect($closure)->toThrow(new PhpErrorException("`E_WARNING` Undefined variable \$b"));
            }

        });

        it("converts E_WARNING error to an exception", function () {

            $closure = function () {
                $a = str_split();
            };
            if (PHP_MAJOR_VERSION < 8) {
                expect($closure)->toThrow(new PhpErrorException("`E_WARNING` str_split() expects at least 1 parameter, 0 given"));
            } else {
                expect($closure)->toThrow(new ArgumentCountError());
            }

        });

        it("uses default error reporting settings", function () {

            $describe = $this->root->describe("", function () {

                $this->describe("->_errorHandler()", function () {

                    $this->it("ignores E_NOTICE", function () {
                        $closure = function () {
                            $a = $b;
                        };
                        $this->expect($closure)->not->toThrow();
                    });

                });

            });

            error_reporting(E_ALL ^ E_WARNING ^ E_NOTICE);
            $this->suite->run();
            error_reporting(E_ALL);

            expect($this->suite->status())->toBe(0);

        });

        it('respects the error_reporting() level', function () {

            $closure = function () {
                trigger_error('deprecated', E_USER_DEPRECATED);
            };

            error_reporting(E_ALL ^ E_USER_DEPRECATED);
            expect($closure)->not->toThrow();
            error_reporting(E_ALL);

        });

        it('ignores supressed errors', function () {

            $closure = function () {
                $failing = function () {
                    $a = $b;
                };
                @$failing();
            };
            expect($closure)->not->toThrow();
        });

    });

    describe("->reporters()", function () {

        it("returns the reporters", function () {

            $describe = $this->root->describe("", function () {});

            $reporters = Double::instance();
            $this->suite->run(['reporters' => $reporters]);

            expect($this->suite->reporters())->toBe($reporters);

        });

    });

    describe("->stop()", function () {

        it("sends the stop event", function () {

            $describe = $this->root->describe("", function () {});

            $reporters = Double::instance();

            expect($reporters)->toReceive('dispatch')->with('stop', Arg::toBeAnInstanceOf('Kahlan\Summary'));

            $this->suite->run(['reporters' => $reporters]);
            $this->suite->stop();

            expect($this->suite->reporters())->toBe($reporters);

        });

    });

});
