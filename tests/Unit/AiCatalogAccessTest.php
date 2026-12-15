<?php

use App\Http\Middleware\CatalogAccess;
use App\Models\Question;
use App\Models\User;
use App\Policies\QuestionPolicy;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(Tests\TestCase::class);

test('the catalog roles can only read catalog pages and log out', function () {
    foreach (['lector_global', 'operador_chatgpt', 'operador_gemini'] as $role) {
        $user = new User(['role' => $role, 'activo' => true]);
        foreach ([
            ['GET', 'catalog.questions', true],
            ['GET', 'catalog.prompts', true],
            ['POST', 'logout', true],
            ['GET', 'questions.action.resume', false],
            ['GET', 'prompts.mine.edit', false],
            ['POST', 'prompts.propose.store', false],
            ['POST', 'validations.process_review', false],
            ['POST', 'livewire.update', false],
            ['DELETE', 'questions.destroy', false],
        ] as [$method, $name, $allowed]) {
            $request = Request::create('/test', $method);
            $request->setUserResolver(fn () => $user);
            $request->setRouteResolver(fn () => (new Route([$method], 'test', fn () => null))->name($name));
            $run = fn () => (new CatalogAccess())->handle($request, fn () => response('ok'));
            if ($allowed) {
                expect($run()->getStatusCode())->toBe(200);
            } else {
                try {
                    $run();
                    $this->fail("Acceso indebido a {$name} como {$role}");
                } catch (HttpException $e) {
                    expect($e->getStatusCode())->toBe(403);
                }
            }
        }
    }
});

test('a human validator keeps question authorship permissions separate', function () {
    $byron = new User(['email' => 'byron.moreano@gmail.com', 'role' => 'validador']);
    $byron->id = 6;
    $draft = new Question(['author_id' => 6, 'status' => 'borrador']);
    $policy = new QuestionPolicy();
    expect($policy->create($byron))->toBeFalse()
        ->and($policy->update($byron, $draft))->toBeFalse()
        ->and($policy->submit($byron, $draft))->toBeFalse();
});

test('provider catalog scopes lists and direct details to the same engine', function () {
    config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
    $db = \Illuminate\Support\Facades\DB::connection();
    $db->statement('create table users (id integer primary key, name text)');
    $db->statement('create table questions (id integer primary key, author_id integer)');
    $db->statement('create table validations (question_id integer, ai_engine text, status text, failure_reason text)');
    $db->statement('create table prompts (id integer primary key, owner_id integer, ai_engine text)');
    foreach (['gemini', 'chatgpt'] as $index => $engine) {
        $id = $index + 1;
        $db->table('questions')->insert(['id' => $id, 'author_id' => 42]);
        $db->table('validations')->insert(['question_id' => $id, 'ai_engine' => ucfirst($engine), 'status' => 'completado']);
        $db->table('prompts')->insert(['id' => $id, 'owner_id' => 42, 'ai_engine' => $engine]);
    }
    // La autoría histórica del operador tampoco concede acceso.
    foreach ([3, 4, 5, 6] as $id) {
        $db->table('questions')->insert(['id' => $id, 'author_id' => 99]);
    }
    foreach ([
        [3, 'Gemini', 'completado', null],
        [3, 'ChatGPT', 'completado', null],
        [3, 'ChatGPT', 'completado', null],
        [4, 'Gemini', 'pendiente', null],
        [5, 'ChatGPT', 'failed', 'timeout'],
        [6, 'Gemini', 'completado', 'error'],
    ] as [$question, $motor, $status, $failure]) {
        $db->table('validations')->insert([
            'question_id' => $question, 'ai_engine' => $motor,
            'status' => $status, 'failure_reason' => $failure,
        ]);
    }
    foreach (['operador_gemini' => [1], 'operador_chatgpt' => [2], 'lector_global' => [2, 1]] as $role => $ids) {
        foreach (['catalog.questions', 'catalog.prompts'] as $route) {
            $request = Request::create('/test');
            $user = new User(['role' => $role]);
            $user->id = 99;
            $request->setUserResolver(fn () => $user);
            $request->setRouteResolver(fn () => (new Route('GET', 'test', fn () => null))->name($route));
            $controller = new \App\Http\Controllers\CatalogController();
            $expected = $route === 'catalog.prompts' ? $ids : match ($role) {
                'operador_gemini' => [3, 1],
                'operador_chatgpt' => [3, 2],
                'lector_global' => [6, 5, 4, 3, 2, 1],
            };
            expect($controller->show($request)->getData()['rows']->pluck('id')->all())->toBe($expected);
            if ($route === 'catalog.questions' && $role !== 'lector_global') {
                foreach ([4, 5, 6] as $hidden) {
                    expect(fn () => $controller->show($request, $hidden))
                        ->toThrow(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
                }
            }
            if (count($ids) === 1) {
                expect(fn () => $controller->show($request, 3 - $ids[0]))
                    ->toThrow(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
            }
        }
    }
});
