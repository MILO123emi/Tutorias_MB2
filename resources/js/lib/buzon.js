// Textos del buzón de sugerencias, compartidos por la vista del estudiante y la del admin.
export const CATEGORIAS = [
  { value: "SOBRE_EL_SISTEMA", title: "Sobre el sistema" },
  { value: "SOBRE_TUTOR", title: "Sobre un tutor" },
  { value: "SOBRE_ESTUDIANTE", title: "Sobre un estudiante" },
  { value: "OTRO", title: "Otro" },
];

export const ESTADOS = {
  ABIERTA: { texto: "Recibida", clase: "pill-amarillo" },
  EN_REVISION: { texto: "En revisión", clase: "pill-azul" },
  CERRADA: { texto: "Respondida", clase: "pill-verde" },
};

export const nombreCategoria = (valor) => CATEGORIAS.find((c) => c.value === valor)?.title ?? valor;
