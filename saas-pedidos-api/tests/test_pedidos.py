import copy

import pytest
from fastapi.testclient import TestClient

import main

SEED_ORIGINAL = copy.deepcopy(main.BD_MEMORIA_PEDIDOS)

PEDIDO_VALIDO = {
    "cliente_final": "Andrea Ríos",
    "producto": ["Teclado mecánico"],
    "cantidad": 2,
    "total": 150.0
}


@pytest.fixture(autouse=True)
def _restaurar_seed():
    main.BD_MEMORIA_PEDIDOS.clear()
    for tenant, pedidos in SEED_ORIGINAL.items():
        main.BD_MEMORIA_PEDIDOS[tenant] = copy.deepcopy(pedidos)
    yield


@pytest.fixture
def cliente():
    with TestClient(main.app) as cliente_http:
        yield cliente_http


# --- T1-T4: validacion de entrada (cantidad > 0, total > 0) ---

def test_t1_post_cantidad_cero_422(cliente):
    respuesta = cliente.post("/api/tienda_norte/pedidos", json={**PEDIDO_VALIDO, "cantidad": 0})
    assert respuesta.status_code == 422


def test_t2_post_cantidad_negativa_422(cliente):
    respuesta = cliente.post("/api/tienda_norte/pedidos", json={**PEDIDO_VALIDO, "cantidad": -3})
    assert respuesta.status_code == 422


def test_t3_post_total_cero_422(cliente):
    respuesta = cliente.post("/api/tienda_norte/pedidos", json={**PEDIDO_VALIDO, "total": 0})
    assert respuesta.status_code == 422


def test_t4_post_total_negativo_422(cliente):
    respuesta = cliente.post("/api/tienda_norte/pedidos", json={**PEDIDO_VALIDO, "total": -10})
    assert respuesta.status_code == 422


# --- T5: registro valido ---

def test_t5_post_valido_201_y_aparece_en_get(cliente):
    respuesta = cliente.post("/api/tienda_norte/pedidos", json=PEDIDO_VALIDO)
    assert respuesta.status_code == 201
    pedido = respuesta.json()["pedido"]
    assert pedido["id"] == 4
    assert pedido["estado"] == "Pendiente"
    listado = cliente.get("/api/tienda_norte/pedidos").json()["pedidos"]
    assert any(registro["id"] == 4 for registro in listado)


# --- T6-T8: cambio de estado ---

def test_t6_put_estado_valido_200(cliente):
    respuesta = cliente.put("/api/tienda_norte/pedidos/1/estado", json={"estado": "Pagado"})
    assert respuesta.status_code == 200
    assert respuesta.json()["pedido"]["estado"] == "Pagado"


def test_t7_put_estado_invalido_422(cliente):
    respuesta = cliente.put("/api/tienda_norte/pedidos/1/estado", json={"estado": "Enviad"})
    assert respuesta.status_code == 422


def test_t8_put_campo_extra_422(cliente):
    respuesta = cliente.put("/api/tienda_norte/pedidos/1/estado", json={"estdo": "Pagado"})
    assert respuesta.status_code == 422


# --- T9: aislamiento en mutaciones ---
# El id es local por tenant (D2): un id que solo existe en tienda_norte no debe
# ser accesible ni mutable a traves de tienda_sur.

def test_t9_put_pedido_de_otro_tenant_404(cliente):
    cliente.post("/api/tienda_norte/pedidos", json=PEDIDO_VALIDO)
    assert cliente.get("/api/tienda_norte/pedidos/4").status_code == 200
    respuesta = cliente.put("/api/tienda_sur/pedidos/4/estado", json={"estado": "Pagado"})
    assert respuesta.status_code == 404
    assert cliente.get("/api/tienda_norte/pedidos/4").json()["pedido"]["estado"] == "Pendiente"


# --- T10-T12: eliminacion ---

def test_t10_delete_200_y_no_esta_en_get(cliente):
    respuesta = cliente.delete("/api/tienda_norte/pedidos/1")
    assert respuesta.status_code == 200
    assert respuesta.json()["mensaje"] == "Pedido eliminado"
    assert cliente.get("/api/tienda_norte/pedidos/1").status_code == 404


def test_t11_delete_repetido_404(cliente):
    assert cliente.delete("/api/tienda_norte/pedidos/1").status_code == 200
    assert cliente.delete("/api/tienda_norte/pedidos/1").status_code == 404


def test_t12_delete_de_otro_tenant_404_no_borra_el_del_dueno(cliente):
    cliente.post("/api/tienda_norte/pedidos", json=PEDIDO_VALIDO)
    respuesta = cliente.delete("/api/tienda_sur/pedidos/4")
    assert respuesta.status_code == 404
    assert cliente.get("/api/tienda_norte/pedidos/4").status_code == 200
    assert cliente.get("/api/tienda_norte/pedidos/1").status_code == 200


def test_t12b_mismo_id_en_distintos_tenants_no_se_mezcla(cliente):
    """Cada tenant resuelve su propio id: borrar en uno no toca el otro."""
    assert cliente.delete("/api/tienda_sur/pedidos/1").status_code == 200
    assert cliente.get("/api/tienda_sur/pedidos/1").status_code == 404
    assert cliente.get("/api/tienda_norte/pedidos/1").status_code == 200
    assert cliente.get("/api/tienda_norte/pedidos/1").json()["pedido"]["cliente_final"] == "Juan Pérez"


# --- T13-T14: regresion del GET por id ---

def test_t13_get_por_id_existente_200(cliente):
    respuesta = cliente.get("/api/tienda_norte/pedidos/3")
    assert respuesta.status_code == 200
    assert respuesta.json()["pedido"]["cliente_final"] == "Luis Martínez"


def test_t14_get_por_id_inexistente_404(cliente):
    assert cliente.get("/api/tienda_norte/pedidos/99").status_code == 404


# --- T15: tenant inexistente en las 5 rutas ---

def test_t15_tenant_inexistente_404_en_todas_las_rutas(cliente):
    assert cliente.get("/api/tienda_fantasma/pedidos").status_code == 404
    assert cliente.get("/api/tienda_fantasma/pedidos/1").status_code == 404
    assert cliente.post("/api/tienda_fantasma/pedidos", json=PEDIDO_VALIDO).status_code == 404
    assert cliente.put("/api/tienda_fantasma/pedidos/1/estado", json={"estado": "Pagado"}).status_code == 404
    assert cliente.delete("/api/tienda_fantasma/pedidos/1").status_code == 404


# --- T16: aislamiento en lectura ---

def test_t16_get_no_ve_pedidos_de_otro_tenant(cliente):
    pedidos_norte = cliente.get("/api/tienda_norte/pedidos").json()["pedidos"]
    pedidos_sur = cliente.get("/api/tienda_sur/pedidos").json()["pedidos"]
    assert [pedido["cliente_final"] for pedido in pedidos_norte] == ["Juan Pérez", "Ana Gómez", "Luis Martínez"]
    assert [pedido["cliente_final"] for pedido in pedidos_sur] == ["María López", "Carlos Ruiz", "Sofía Torres"]
    cliente.post("/api/tienda_norte/pedidos", json=PEDIDO_VALIDO)
    assert len(cliente.get("/api/tienda_sur/pedidos").json()["pedidos"]) == 3
