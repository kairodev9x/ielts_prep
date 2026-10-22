<?php

declare(strict_types=1);

namespace Domain\Shared\States;

use Illuminate\Contracts\Database\Eloquent\Castable;
use Illuminate\Support\Str;
use JsonSerializable;
use Stringable;

/**
 * Model lifecycle state (ADR-0015).
 *
 * A state family is an abstract subclass that lists every state and its allowed
 * transitions; each state is a final subclass of the family:
 *
 *     abstract class ExamVersionState extends State
 *     {
 *         public static function transitions(): array
 *         {
 *             return [Draft::class => [Published::class], Published::class => []];
 *         }
 *     }
 *
 *     final class Draft extends ExamVersionState {}
 *
 * Use it as a model cast with `'state' => ExamVersionState::class` and change it with
 * `$model->state = $model->state->transitionTo(Published::class)`.
 */
abstract class State implements Castable, JsonSerializable, Stringable
{
    final public function __construct() {}

    /**
     * Every state of the family as a key (terminal states map to []), with the states it may move to.
     *
     * @return array<class-string<State>, list<class-string<State>>>
     */
    abstract public static function transitions(): array;

    /**
     * Value stored in the database, e.g. HalfOpen => "half_open".
     */
    public static function name(): string
    {
        return Str::snake(class_basename(static::class));
    }

    /**
     * Resolve a stored value to a state; call it on the family class.
     */
    public static function fromName(string $name): static
    {
        foreach (array_keys(static::transitions()) as $state) {
            if (is_a($state, static::class, true) && $state::name() === $name) {
                return new $state;
            }
        }

        throw UnknownState::named($name, static::class);
    }

    /**
     * @param  class-string<State>  $state
     */
    public function canTransitionTo(string $state): bool
    {
        return in_array($state, static::transitions()[static::class] ?? [], true);
    }

    /**
     * @template T of State
     *
     * @param  class-string<T>  $state
     * @return T
     *
     * @throws InvalidStateTransition
     */
    public function transitionTo(string $state): State
    {
        if (! $this->canTransitionTo($state)) {
            throw InvalidStateTransition::between($this, $state);
        }

        return new $state;
    }

    public function equals(State $other): bool
    {
        return $other::class === static::class;
    }

    public function __toString(): string
    {
        return static::name();
    }

    public function jsonSerialize(): string
    {
        return static::name();
    }

    /**
     * @param  array<array-key, string>  $arguments
     */
    public static function castUsing(array $arguments): StateCast
    {
        return new StateCast(static::class);
    }
}
