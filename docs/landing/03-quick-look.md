---
view: components.packages.quick-look
title: A quick look
subtitle: A use case as an Action that sends a Context through a task pipeline.
file: app/Actions/PlaceOrderAction.php
language: php
code: |
  class PlaceOrderAction extends Action
  {
      public function handle(OrderContext $context): Order
      {
          return DB::transaction(fn () => $this->tasks($context, [
              CalculateTotalTask::class,
              ReserveStockTask::class,
              CreateOrderTask::class,
          ])->order);
      }
  }

  $order = PlaceOrderAction::make()->handle(new OrderContext($user, $items));
---
