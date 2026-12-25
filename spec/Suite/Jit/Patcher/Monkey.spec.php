<?php
namespace Kahlan\Spec\Suite\Jit\Patcher;

use Kahlan\Suite;
use Kahlan\Jit\Parser;
use Kahlan\Jit\Patcher\Monkey;

describe("Monkey", function () {

    beforeEach(function () {
        $this->path = 'spec/Fixture/Jit/Patcher/Monkey';
        $this->patcher = new Monkey();
    });

    beforeAll(function () {
        Suite::$PHP = 7;
    });

    afterAll(function () {
        Suite::$PHP = PHP_MAJOR_VERSION;
    });

    describe("->process()", function () {

        it("patches class's methods", function () {

            skipIfWindows();

            $nodes = Parser::parse(file_get_contents($this->path . '/Class.php'));
            $expected = file_get_contents($this->path . '/ClassProcessed.php');
            $actual = Parser::unparse($this->patcher->process($nodes));
            expect($actual)->toBe($expected);

        });

        it("patches trait's methods", function () {

            $nodes = Parser::parse(file_get_contents($this->path . '/Trait.php'));
            $expected = file_get_contents($this->path . '/TraitProcessed.php');
            $actual = Parser::unparse($this->patcher->process($nodes));
            expect($actual)->toBe($expected);

        });

        it("patches plain php file", function () {

            $nodes = Parser::parse(file_get_contents($this->path . '/Plain.php'));
            $expected = file_get_contents($this->path . '/PlainProcessed.php');
            $actual = Parser::unparse($this->patcher->process($nodes));
            expect($actual)->toBe($expected);

        });

        it("patches errored php file", function () {

            $nodes = Parser::parse(file_get_contents($this->path . '/Errored.php'));
            $expected = file_get_contents($this->path . '/ErroredProcessed.php');
            $actual = Parser::unparse($this->patcher->process($nodes));
            expect($actual)->toBe($expected);

        });

        it("patches use statements", function () {

            $nodes = Parser::parse(file_get_contents($this->path . '/Use.php'));
            $expected = file_get_contents($this->path . '/UseProcessed.php');
            $actual = Parser::unparse($this->patcher->process($nodes));
            expect($actual)->toBe($expected);

        });

        it("patches mixed namespaces", function () {

            $nodes = Parser::parse(file_get_contents($this->path . '/MixedNamespaces.php'));
            $expected = file_get_contents($this->path . '/MixedNamespacesProcessed.php');
            $actual = Parser::unparse($this->patcher->process($nodes));
            expect($actual)->toBe($expected);

        });

        it("patches with declare statements", function () {

            $nodes = Parser::parse(file_get_contents($this->path . '/DeclareStrictTypes.php'));
            $expected = file_get_contents($this->path . '/DeclareStrictTypesProcessed.php');
            $actual = Parser::unparse($this->patcher->process($nodes));
            expect($actual)->toBe($expected);

        });

        it("patches named arguments", function () {

            $nodes = Parser::parse(file_get_contents($this->path . '/NamedArguments.php'));
            $expected = file_get_contents($this->path . '/NamedArgumentsProcessed.php');
            $actual = Parser::unparse($this->patcher->process($nodes));
            expect($actual)->toBe($expected);

        });

        it("patches return by reference", function () {

            $nodes = Parser::parse(file_get_contents($this->path . '/ReturnByReference.php'));
            $expected = file_get_contents($this->path . '/ReturnByReferenceProcessed.php');
            $actual = Parser::unparse($this->patcher->process($nodes));
            expect($actual)->toBe($expected);

        });

        it("patches comments", function () {

            skipIfWindows();

            $nodes = Parser::parse(file_get_contents($this->path . '/Comment.php'));
            $expected = file_get_contents($this->path . '/CommentProcessed.php');
            $actual = Parser::unparse($this->patcher->process($nodes));
            expect($actual)->toBe($expected);

        });

        it("patches comments in files using CRLF line endings", function () {

            $code = file_get_contents($this->path . '/Comment.php');
            $nodes = Parser::parse(preg_replace('~\r?\n~', "\r\n", $code));
            $expected = file_get_contents($this->path . '/CommentProcessed.php');
            $actual = Parser::unparse($this->patcher->process($nodes));
            expect($actual)->toBe(preg_replace('~\r?\n~', "\r\n", $expected));

        });

    });

    describe("->patchable()", function () {

        it("return `true`", function () {

            expect($this->patcher->patchable('SomeClass'))->toBe(true);

        });

    });

    describe("::blacklisted()", function () {

        it("checks that blacklisted function returns `false`", function () {

            foreach (Monkey::blacklisted() as $name) {
                expect(Monkey::blacklisted($name))->toBe(true);
            }

        });

    });
});
