<?php
namespace App\Controller\Admin;

use App\Controller\AppController;

class UsersController extends AppController
{
    public function index()
    {
        $this->set('title', 'Manage Users');
        
        $isAjax = $this->request->is('ajax') && $this->request->getQuery('ajax') == 1;
        
        // Get page and limit for pagination
        $page = (int)$this->request->getQuery('page', 1);
        $limit = (int)$this->request->getQuery('limit', 5);

        // Build query
        $query = $this->Users->find()
            ->select(['id', 'username', 'email', 'status', 'created'])
            ->order(['Users.created' => 'DESC']);

        // Handle AJAX request
        if ($isAjax) {
            // Clone for counting
            $countQuery = clone $query;
            $total = $countQuery->count();
            
            // Apply pagination
            $users = $query
                ->limit($limit)
                ->page($page)
                ->all();

            $pagination = [
                'currentPage' => $page,
                'totalPages' => ceil($total / $limit),
                'totalRecords' => $total,
                'limit' => $limit,
                'hasPrev' => $page > 1,
                'hasNext' => $page < ceil($total / $limit)
            ];

            // Format users for JSON
            $formattedUsers = [];
            foreach ($users as $user) {
                $formattedUsers[] = [
                    'id' => $user->id,
                    'username' => $user->username,
                    'email' => $user->email,
                    'status' => $user->status,
                    'created' => $user->created instanceof \DateTime ? $user->created->format('d M Y') : $user->created,
                ];
            }

            $this->setResponse($this->response->withType('application/json'));
            return $this->response->withStringBody(json_encode([
                'success' => true,
                'users' => $formattedUsers,
                'pagination' => $pagination
            ]));
        }

        // Regular request - use CakePHP pagination
        $users = $this->paginate($query, [
            'limit' => $limit
        ]);

        $this->set(compact('users'));
    }

    public function toggleStatus($id)
    {
        $this->request->allowMethod(['post']);

        $this->viewBuilder()->setClassName('Json');

        $user = $this->Users->get($id);

        $status = $this->request->getData('status');

        if (!in_array($status, ['active', 'inactive'])) {
            $this->set([
                'success' => false,
                'message' => 'Invalid status',
            ]);
            $this->viewBuilder()->setOption('serialize', ['success', 'message']);
            return;
        }

        $user->status = $status;

        if ($this->Users->save($user)) {
            $this->set([
                'success' => true,
                'message' => 'User status updated successfully',
            ]);
        } else {
            $this->set([
                'success' => false,
                'message' => 'Unable to update status',
            ]);
        }

        $this->viewBuilder()->setOption('serialize', ['success', 'message']);
    }
}