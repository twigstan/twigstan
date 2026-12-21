<?php

declare(strict_types=1);

namespace TwigStan\Processing\Compilation\PhpVisitor;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use PhpParser\NodeVisitor;
use PhpParser\NodeVisitorAbstract;

/**
 * Since Twig 3.32, a template that imports macros in its body resets them when its last render ends.
 * The reset assigns [] to $this->macros, which TwigStan types with the imported macros,
 * and the try around the body hides the imports from flattening.
 *
 * Find:    private int $activeRenders = 0;
 * Replace: (nothing)
 *
 * Find:    ++$this->activeRenders;
 *          try {
 *              BODY
 *          } finally {
 *              if (!--$this->activeRenders) {
 *                  $this->macros = [];
 *              }
 *          }
 * Replace: BODY
 */
final class RemoveMacroResetVisitor extends NodeVisitorAbstract
{
    public function leaveNode(Node $node): null | int | Node
    {
        if ($node instanceof Stmt\Property && $node->props[0]->name->name === 'activeRenders') {
            return NodeVisitor::REMOVE_NODE;
        }

        if ( ! $node instanceof Stmt\ClassMethod || $node->stmts === null) {
            return null;
        }

        $stmts = [];
        foreach ($node->stmts as $stmt) {
            if ($stmt instanceof Stmt\Expression && $stmt->expr instanceof Expr\PreInc && $this->isActiveRenders($stmt->expr->var)) {
                continue;
            }

            if ($stmt instanceof Stmt\TryCatch && $stmt->catches === [] && $stmt->finally !== null && $this->decrementsActiveRenders($stmt->finally)) {
                array_push($stmts, ...$stmt->stmts);

                continue;
            }

            $stmts[] = $stmt;
        }

        $node->stmts = $stmts;

        return $node;
    }

    private function decrementsActiveRenders(Stmt\Finally_ $finally): bool
    {
        return (new NodeFinder())->findFirst(
            $finally->stmts,
            fn(Node $node) => $node instanceof Expr\PreDec && $this->isActiveRenders($node->var),
        ) !== null;
    }

    private function isActiveRenders(Expr $expr): bool
    {
        return $expr instanceof Expr\PropertyFetch
            && $expr->var instanceof Expr\Variable
            && $expr->var->name === 'this'
            && $expr->name instanceof Node\Identifier
            && $expr->name->name === 'activeRenders';
    }
}
