const router = require('express').Router();
const asyncHandler = require('../utils/asyncHandler');
const controller = require('../controllers/produtosController');
const { autenticar, autorizar } = require('../middlewares/auth');

router.use(autenticar);
router.get('/', asyncHandler(controller.listar));
router.get('/:id', asyncHandler(controller.buscar));
router.post('/', autorizar('ADMIN', 'GESTOR'), asyncHandler(controller.criar));
router.put('/:id', autorizar('ADMIN', 'GESTOR'), asyncHandler(controller.atualizar));
router.delete('/:id', autorizar('ADMIN', 'GESTOR'), asyncHandler(controller.desativar));

module.exports = router;
