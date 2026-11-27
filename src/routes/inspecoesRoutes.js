const router = require('express').Router();
const asyncHandler = require('../utils/asyncHandler');
const controller = require('../controllers/inspecoesController');
const { autenticar } = require('../middlewares/auth');

router.use(autenticar);
router.get('/', asyncHandler(controller.listar));
router.get('/:id', asyncHandler(controller.buscar));
router.post('/', asyncHandler(controller.iniciar));
router.put('/:id/respostas/:itemId', asyncHandler(controller.responder));
router.post('/:id/finalizar', asyncHandler(controller.finalizar));

module.exports = router;
