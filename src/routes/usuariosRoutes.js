const router = require('express').Router();
const asyncHandler = require('../utils/asyncHandler');
const controller = require('../controllers/usuariosController');
const { autenticar, autorizar } = require('../middlewares/auth');

router.use(autenticar);
router.get('/', autorizar('ADMIN', 'GESTOR'), asyncHandler(controller.listar));
router.get('/:id', autorizar('ADMIN', 'GESTOR'), asyncHandler(controller.buscar));
router.post('/', autorizar('ADMIN'), asyncHandler(controller.criar));
router.put('/:id', autorizar('ADMIN'), asyncHandler(controller.atualizar));
router.delete('/:id', autorizar('ADMIN'), asyncHandler(controller.desativar));

module.exports = router;
