<?php 
namespace Tonka\DriftQL;

use Clicalmani\Core\Http\Request;
use Clicalmani\Core\Http\RequestInterface;
use Clicalmani\Core\Http\ResponseInterface;
use Clicalmani\Validation\AsValidator;

/**
 * Class WriteBridge
 *
 * Handles resource creation (store) and modification (update) requests 
 * over the DriftQL bridge layer.
 *
 * @package Tonka\DriftQL
 * @author clicalmani
 */
class WriteBridge extends Bridge
{
    /**
     * Handle the incoming write request (store or update).
     *
     * @param \Clicalmani\Core\Http\RequestInterface $request
     * @return \Clicalmani\Core\Http\ResponseInterface
     */
    #[AsValidator(
        __dq_model: 'required|dql_model'
    )]
    public function __invoke(RequestInterface $request) : ResponseInterface
    {
        // Dynamically resolve policy action based on presence of resource ID
        if ($policy = $this->getPolicy($request->__dq_id ? 'update' : 'store')) {
            if (!$policy->authorize()) {
                return response()->forbidden();
            }
            
            try {
                /** @var \Clicalmani\Database\Factory\Models\Elegant */
                $instance = $this->getModel();

                // Populate model properties from request payload
                $instance->swap();

                // Persist model changes to the database
                $instance->save();

                return response()->success($instance);
            } catch (\PDOException $e) {
                return response()->status(400)->error($e->getMessage());
            }
        }
        
        return response()->status(400)->error('Unauthorized action or policy not found.');
    }
}