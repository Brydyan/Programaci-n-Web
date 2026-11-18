"""API multi-tenant de pedidos (FastAPI + Pydantic).

Implementa el SDD `2026-11-17-pedidos-mutaciones-validacion`:
D1 resolutor centralizado tenant -> pedido, D2 id unico por tenant, D3 producto como list[str],
D4 estado como Literal, D5 extra="forbid", D6 cantidad/total con gt=0, D9 aislamiento por particion.
"""

from typing import Literal

from fastapi import FastAPI, HTTPException
from pydantic import BaseModel, ConfigDict, Field

# Punto de entrada: Inversion de control estructural
app = FastAPI(
    title="SaaS API de Pedido",
    description="Prototipo Ágil Multitenant para gestión de pedidos de cliente",
    version="1.0.0"
)

EstadoPedido = Literal["Pendiente", "Pagado", "Enviado", "Cancelado"]


class PedidoEntrada(BaseModel):
    cliente_final: str = Field(min_length=1, max_length=120, description="Nombre del cliente que recibe el pedido")
    producto: list[str] = Field(min_length=1, description="Productos que componen el pedido")
    cantidad: int = Field(gt=0, description="Unidades del producto; debe ser mayor que 0")
    total: float = Field(gt=0, allow_inf_nan=False, description="Importe total; debe ser mayor que 0")


class PedidoEstadoEntrada(BaseModel):
    model_config = ConfigDict(extra="forbid")
    estado: EstadoPedido = Field(description="Nuevo estado del pedido")


class PedidoSalida(BaseModel):
    id: int
    cliente_final: str
    producto: list[str]
    cantidad: int
    total: float
    estado: EstadoPedido


class PedidoRespuesta(BaseModel):
    tenant_id: str
    pedido: PedidoSalida


class PedidoListaRespuesta(BaseModel):
    tenant_id: str
    pedidos: list[PedidoSalida]


class PedidoEliminadoRespuesta(BaseModel):
    tenant_id: str
    pedido_id: int
    mensaje: str


# Simulacion en memoria particionada por Tenant(Inquilino)
BD_MEMORIA_PEDIDOS = {
    "tienda_norte" : [
        {"id": 1, "cliente_final": "Juan Pérez", "producto": ["Laptop"], "cantidad": 1, "total": 1000.0, "estado": "Pendiente"},
        {"id": 2, "cliente_final": "Ana Gómez", "producto": ["Tablet"], "cantidad": 3, "total": 500.0, "estado": "Enviado"},
        {"id": 3, "cliente_final": "Luis Martínez", "producto": ["Auriculares"], "cantidad": 5, "total": 250.0, "estado": "Cancelado"}
    ],
    "tienda_sur" : [
        {"id": 1, "cliente_final": "María López", "producto": ["Smartphone"], "cantidad": 2, "total": 1200.0, "estado": "Pagado"},
        {"id": 2, "cliente_final": "Carlos Ruiz", "producto": ["Monitor"], "cantidad": 1, "total": 300.0, "estado": "Pendiente"},
        {"id": 3, "cliente_final": "Sofía Torres", "producto": ["Teclado"], "cantidad": 4, "total": 200.0, "estado": "Enviado"}
    ]
}


def _resolver_pedido(tenant_id: str, pedido_id: int) -> tuple[list[dict], int]:
    """Resuelve el pedido dentro del tenant. Aislamiento estructural (D1)."""
    if tenant_id not in BD_MEMORIA_PEDIDOS:
        raise HTTPException(status_code=404, detail="Tenant no encontrado")
    pedidos = BD_MEMORIA_PEDIDOS[tenant_id]
    for indice, pedido in enumerate(pedidos):
        if pedido["id"] == pedido_id:
            return pedidos, indice
    raise HTTPException(status_code=404, detail="Pedido no encontrado")


def _siguiente_id(pedidos: list[dict]) -> int:
    """Id local del tenant: max(ids) + 1 (D2)."""
    return max((pedido["id"] for pedido in pedidos), default=0) + 1


@app.get("/")
async def estado_servicio():
    return {"servicio": "SaaS Pedidos Activos", "arquitectura": "Multitenant API-first / JSON Puro", "version": "1.0.0"}

@app.get("/api/{tenant_id}/pedidos", response_model=PedidoListaRespuesta)
async def listar_pedidos_por_tenant(tenant_id: str):
    if tenant_id not in BD_MEMORIA_PEDIDOS:
        raise HTTPException(status_code=404, detail="Tenant no encontrado")
    return {"tenant_id": tenant_id, "pedidos": BD_MEMORIA_PEDIDOS[tenant_id]}

@app.get("/api/{tenant_id}/pedidos/{pedido_id}", response_model=PedidoRespuesta)
async def buscar_pedido_por_id(tenant_id: str, pedido_id: int):
    pedidos, indice = _resolver_pedido(tenant_id, pedido_id)
    return {"tenant_id": tenant_id, "pedido": pedidos[indice]}

@app.post("/api/{tenant_id}/pedidos", response_model=PedidoRespuesta, status_code=201)
async def registrar_pedido(tenant_id: str, pedido: PedidoEntrada):
    if tenant_id not in BD_MEMORIA_PEDIDOS:
        raise HTTPException(status_code=404, detail="Tenant no encontrado")
    pedidos = BD_MEMORIA_PEDIDOS[tenant_id]
    nuevo_pedido = {
        "id": _siguiente_id(pedidos),
        "cliente_final": pedido.cliente_final,
        "producto": pedido.producto,
        "cantidad": pedido.cantidad,
        "total": pedido.total,
        "estado": "Pendiente"
    }
    pedidos.append(nuevo_pedido)
    return {"tenant_id": tenant_id, "pedido": nuevo_pedido}

@app.put("/api/{tenant_id}/pedidos/{pedido_id}/estado", response_model=PedidoRespuesta)
async def cambiar_estado_pedido(tenant_id: str, pedido_id: int, estado: PedidoEstadoEntrada):
    pedidos, indice = _resolver_pedido(tenant_id, pedido_id)
    pedidos[indice]["estado"] = estado.estado
    return {"tenant_id": tenant_id, "pedido": pedidos[indice]}

@app.delete("/api/{tenant_id}/pedidos/{pedido_id}", response_model=PedidoEliminadoRespuesta)
async def eliminar_pedido(tenant_id: str, pedido_id: int):
    pedidos, indice = _resolver_pedido(tenant_id, pedido_id)
    del pedidos[indice]
    return {"tenant_id": tenant_id, "pedido_id": pedido_id, "mensaje": "Pedido eliminado"}
