# symfony-schedule

Version: 2.0.0

What the Symfony Scheduler runs, made visible: every recurring task with its next run, and each run kept — when, how long, how it ended

## Table of Contents

- [Introduction](#introduction)

`wexample/symfony-schedule` makes what the Symfony Scheduler runs visible. The Scheduler stays the engine — an application declares its tasks as it always does, with `#[AsSchedule]` providers and `#[AsPeriodicTask]` / `#[AsCronTask]` attributes, and the Scheduler's worker runs them —; this bundle adds what the Scheduler does not keep: the list of every recurring task with its next run, and each run as it went through the worker — when it started, how long it took, whether it succeeded, what it threw.

Nothing to write in a task: installing the bundle is enough. The screens are `symfony-schedule-ds`'s.
